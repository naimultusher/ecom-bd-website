<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_number',
        'user_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'district_id',
        'thana_id',
        'district_name',
        'thana_name',
        'delivery_zone',
        'shipping_address',
        'order_note',
        'admin_note',
        'status',
        'source',
        'payment_method',
        'payment_status',
        'coupon_id',
        'coupon_code',
        'subtotal',
        'discount_amount',
        'delivery_charge',
        'total_amount',
        'paid_amount',
        'due_amount',
        'total_weight_kg',
        'courier_provider',
        'courier_consignment_id',
        'courier_tracking_code',
        'courier_status',
        'courier_sent_at',
        'customer_ip',
        'user_agent',
        'confirmed_at',
        'shipped_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_amount' => 'decimal:2',
            'total_weight_kg' => 'decimal:3',
            'courier_sent_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Order $order) {
            if ($order->customer_phone) {
                $order->customer_phone = PhoneNormalizer::normalize($order->customer_phone);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function thana(): BelongsTo
    {
        return $this->belongsTo(Thana::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function smsLogs(): HasMany
    {
        return $this->hasMany(SmsLog::class);
    }

    public function whatsappLogs(): HasMany
    {
        return $this->hasMany(WhatsappLog::class);
    }

    public function voiceCallLogs(): HasMany
    {
        return $this->hasMany(VoiceCallLog::class);
    }

    public static function generateOrderNumber(): string
    {
        $prefix = 'TH-' . now()->format('ym') . '-';
        $random = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        return $prefix . $random;
    }

    public function getMaskedAddressAttribute(): string
    {
        $parts = array_filter([$this->thana_name, $this->district_name]);
        $zoneLabel = implode(', ', $parts);

        return $zoneLabel !== '' ? '***, ' . $zoneLabel : '***';
    }
}
