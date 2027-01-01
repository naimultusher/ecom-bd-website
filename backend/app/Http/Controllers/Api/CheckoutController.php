<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendAdminWhatsappAlertJob;
use App\Jobs\SendMetaCapiEventJob;
use App\Jobs\SendOrderSmsJob;
use App\Jobs\TriggerAiVoiceCallJob;
use App\Models\BlockedContact;
use App\Models\CouponUsage;
use App\Models\IncompleteOrder;
use App\Models\IntegrationSetting;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\OtpService;
use App\Services\Payments\SslCommerzService;
use App\Services\PricingService;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function store(
        Request $request,
        PricingService $pricingService,
        SslCommerzService $sslCommerz,
        OtpService $otpService
    ): JsonResponse {
        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'customer_phone' => 'required|string|max:24',
            'customer_email' => 'nullable|email|max:150',
            'district_id' => 'required|integer|exists:districts,id',
            'thana_id' => 'required|integer|exists:thanas,id',
            'shipping_address' => 'required|string|min:5|max:500',
            'order_note' => 'nullable|string|max:500',
            'payment_method' => 'required|in:cod,partial_cod,sslcommerz,bkash,nagad',
            'coupon_code' => 'nullable|string|max:50',
            'otp_token' => 'nullable|string|max:100',
            'session_id' => 'nullable|string|max:120',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.variant_id' => 'nullable|integer|exists:product_variants,id',
            'items.*.quantity' => 'required|integer|min:1|max:50',
        ]);

        $phone = PhoneNormalizer::normalize($data['customer_phone']);
        if (! PhoneNormalizer::isValidBdMobile($phone)) {
            throw ValidationException::withMessages([
                'customer_phone' => ['Please enter a valid Bangladeshi mobile number (01XXXXXXXXX).'],
            ]);
        }

        if ($otpService->isRequiredFor('checkout') && ! $otpService->consumeToken($data['otp_token'] ?? null, $phone, 'checkout')) {
            throw ValidationException::withMessages([
                'otp_token' => ['Please verify your phone number with the 4-digit OTP before placing your order.'],
            ]);
        }

        if (BlockedContact::isBlocked($phone, $request->ip())) {
            return response()->json([
                'message' => 'Unable to place order. Please contact our helpline for assistance.',
            ], 403);
        }

        // Check selected payment method is enabled in Admin Integration Settings
        $methodEnabled = IntegrationSetting::where('key', $data['payment_method'])
            ->where('is_enabled', true)
            ->exists();

        if (! $methodEnabled) {
            throw ValidationException::withMessages([
                'payment_method' => ['Selected payment method is currently unavailable.'],
            ]);
        }

        $delivery = $pricingService->resolveDelivery((int) $data['district_id'], (int) $data['thana_id']);

        $order = DB::transaction(function () use ($data, $phone, $delivery, $pricingService, $request) {
            $subtotal = 0.0;
            $totalWeight = 0.0;
            $preparedItems = [];

            foreach ($data['items'] as $entry) {
                $product = Product::where('id', $entry['product_id'])
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if (! $product) {
                    throw ValidationException::withMessages(['items' => ['One or more selected products are no longer available.']]);
                }

                $qty = (int) $entry['quantity'];
                $variant = null;

                if (! empty($entry['variant_id'])) {
                    $variant = ProductVariant::where('id', $entry['variant_id'])
                        ->where('product_id', $product->id)
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->first();

                    if (! $variant) {
                        throw ValidationException::withMessages(['items' => ["Invalid variant selected for {$product->name}."]]);
                    }

                    if ($variant->stock_quantity < $qty) {
                        throw ValidationException::withMessages(['items' => ["Only {$variant->stock_quantity} units left for {$product->name} ({$variant->title})."]]);
                    }

                    $variant->decrement('stock_quantity', $qty);
                    $unitPrice = $variant->effective_price;
                    $sku = $variant->sku;
                    $variantTitle = $variant->title;
                    $weight = (float) ($variant->weight_kg ?? $product->weight_kg);
                } else {
                    if ($product->stock_quantity < $qty) {
                        throw ValidationException::withMessages(['items' => ["Only {$product->stock_quantity} units left for {$product->name}."]]);
                    }

                    $product->decrement('stock_quantity', $qty);
                    $unitPrice = $product->effective_price;
                    $sku = $product->sku;
                    $variantTitle = null;
                    $weight = (float) $product->weight_kg;
                }

                $product->increment('sold_count', $qty);
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;
                $totalWeight += $weight * $qty;

                $preparedItems[] = [
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'product_slug' => $product->slug,
                    'variant_title' => $variantTitle,
                    'sku' => $sku,
                    'thumbnail' => $variant?->image ?? $product->thumbnail,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                ];
            }

            $deliveryCharge = (float) $delivery['charge'];
            $couponResult = $pricingService->evaluateCoupon($data['coupon_code'] ?? null, $subtotal, $deliveryCharge, $phone);
            $discountAmount = (float) $couponResult['discount'];
            $effectiveDelivery = $couponResult['free_delivery'] ? 0.0 : $deliveryCharge;
            $totalDiscount = $couponResult['free_delivery'] ? 0.0 : $discountAmount;

            $totalAmount = max(0.0, round($subtotal - $totalDiscount + $effectiveDelivery, 2));

            $order = Order::create([
                'order_number' => Order::generateOrderNumber(),
                'user_id' => $request->user()?->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $phone,
                'customer_email' => $data['customer_email'] ?? null,
                'district_id' => $data['district_id'],
                'thana_id' => $data['thana_id'],
                'district_name' => $delivery['district_name'],
                'thana_name' => $delivery['thana_name'],
                'delivery_zone' => $delivery['zone'],
                'shipping_address' => $data['shipping_address'],
                'order_note' => $data['order_note'] ?? null,
                'status' => OrderStatus::Pending,
                'source' => 'web',
                'payment_method' => PaymentMethod::from($data['payment_method']),
                'payment_status' => PaymentStatus::Unpaid,
                'coupon_id' => $couponResult['coupon']?->id,
                'coupon_code' => $couponResult['coupon']?->code,
                'subtotal' => $subtotal,
                'discount_amount' => $couponResult['free_delivery'] ? $deliveryCharge : $totalDiscount,
                'delivery_charge' => $effectiveDelivery,
                'total_amount' => $totalAmount,
                'paid_amount' => 0.00,
                'due_amount' => $totalAmount,
                'total_weight_kg' => max(0.1, round($totalWeight, 3)),
                'customer_ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $order->items()->createMany($preparedItems);

            if ($couponResult['coupon']) {
                $couponResult['coupon']->increment('usage_count');
                CouponUsage::create([
                    'coupon_id' => $couponResult['coupon']->id,
                    'order_id' => $order->id,
                    'customer_phone' => $phone,
                    'discount_amount' => $discountAmount,
                ]);
            }

            // Convert any matching incomplete/abandoned order
            if (! empty($data['session_id'])) {
                IncompleteOrder::where('session_id', $data['session_id'])
                    ->where('customer_phone', $phone)
                    ->where('status', '!=', 'converted')
                    ->update([
                        'status' => 'converted',
                        'converted_order_id' => $order->id,
                    ]);

                \App\Models\Wishlist::where('session_id', $data['session_id'])
                    ->whereNull('customer_phone')
                    ->update([
                        'customer_name' => $data['customer_name'],
                        'customer_phone' => $phone,
                    ]);
            }

            return $order->load('items');
        });

        // Queue automations (Admin WhatsApp alert, Order Placed SMS, Bangla AI Voice Call, Meta CAPI)
        SendAdminWhatsappAlertJob::dispatch($order);
        SendOrderSmsJob::dispatch($order, 'order_placed');
        TriggerAiVoiceCallJob::dispatch($order);
        SendMetaCapiEventJob::dispatch($order);

        $paymentRedirect = null;
        $paymentMessage = null;
        $advanceDueNow = 0.0;

        if (in_array($data['payment_method'], ['sslcommerz', 'partial_cod'], true)) {
            $payableNow = $data['payment_method'] === 'partial_cod'
                ? $pricingService->calculatePartialCodAdvance((float) $order->total_amount, (float) $order->delivery_charge)
                : (float) $order->total_amount;
            $advanceDueNow = $payableNow;

            if ($payableNow > 0 && IntegrationSetting::where('key', 'sslcommerz')->where('is_enabled', true)->exists()) {
                $init = $sslCommerz->initiate($order, $payableNow, $data['payment_method']);
                if ($init['success']) {
                    $paymentRedirect = $init['redirect_url'];
                } else {
                    $paymentMessage = $init['message'];
                }
            } else {
                $paymentMessage = 'Order placed! Our team will send you the payment link shortly to collect ৳' . number_format($payableNow) . '.';
            }
        }

        return response()->json([
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'payment_method' => $order->payment_method->value,
            'subtotal' => (float) $order->subtotal,
            'discount_amount' => (float) $order->discount_amount,
            'delivery_charge' => (float) $order->delivery_charge,
            'total_amount' => (float) $order->total_amount,
            'paid_amount' => (float) $order->paid_amount,
            'due_amount' => (float) $order->due_amount,
            'advance_due_now' => $advanceDueNow,
            'payment_redirect_url' => $paymentRedirect,
            'payment_message' => $paymentMessage,
        ], 201);
    }
}
