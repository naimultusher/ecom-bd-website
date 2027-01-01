<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 12px; margin: 0; padding: 24px; }
        .header { display: table; width: 100%; border-bottom: 3px solid #F97316; padding-bottom: 14px; margin-bottom: 20px; }
        .header-left, .header-right { display: table-cell; vertical-align: top; }
        .header-right { text-align: right; }
        .brand { font-size: 24px; font-weight: 800; color: #0B0B0B; margin: 0; }
        .brand span { color: #F97316; }
        .meta-box { display: table; width: 100%; margin-bottom: 18px; }
        .col { display: table-cell; width: 50%; vertical-align: top; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background: #0B0B0B; color: #FFFFFF; padding: 8px 10px; text-align: left; font-size: 11px; }
        table.items td { border-bottom: 1px solid #E5E7EB; padding: 9px 10px; }
        .totals { width: 280px; margin-left: auto; margin-top: 16px; border-collapse: collapse; }
        .totals td { padding: 5px 8px; }
        .totals .grand td { background: #FFF7ED; border-top: 2px solid #F97316; font-weight: bold; font-size: 14px; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 99px; font-size: 10px; font-weight: bold; background: #DCFCE7; color: #16A34A; }
        .footer { margin-top: 30px; padding-top: 12px; border-top: 1px solid #E5E7EB; font-size: 10px; color: #6B7280; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-left">
            <p class="brand">{{ $store['store_name'] ?? 'TechHaat' }}<span> BD</span></p>
            <p style="margin:4px 0 0;color:#4B5563;">{{ $store['address'] ?? 'Dhaka, Bangladesh' }}</p>
            <p style="margin:2px 0 0;color:#4B5563;">Helpline: {{ $store['helpline'] ?? '' }} | {{ $store['email'] ?? '' }}</p>
        </div>
        <div class="header-right">
            <h2 style="margin:0;color:#F97316;">INVOICE</h2>
            <p style="margin:4px 0;"><strong>#{{ $order->order_number }}</strong></p>
            <p style="margin:2px 0;color:#6B7280;">Date: {{ $order->created_at->format('d M Y, h:i A') }}</p>
            <div style="margin-top:6px;">{!! $barcodeSvg !!}</div>
        </div>
    </div>

    <div class="meta-box">
        <div class="col">
            <p style="margin:0 0 4px;font-weight:bold;color:#6B7280;">BILL & SHIP TO</p>
            <p style="margin:0;font-size:14px;font-weight:bold;">{{ $order->customer_name }}</p>
            <p style="margin:2px 0;">Phone: <strong>{{ $order->customer_phone }}</strong></p>
            <p style="margin:2px 0;">{{ $order->shipping_address }}</p>
            <p style="margin:2px 0;">{{ $order->thana_name }}, {{ $order->district_name }}</p>
        </div>
        <div class="col" style="text-align:right;">
            <p style="margin:0 0 4px;font-weight:bold;color:#6B7280;">ORDER & COURIER INFO</p>
            <p style="margin:2px 0;">Payment: <strong>{{ strtoupper($order->payment_method->value) }}</strong> <span class="badge">{{ strtoupper($order->payment_status->value) }}</span></p>
            <p style="margin:2px 0;">Status: <strong>{{ strtoupper($order->status->value) }}</strong></p>
            @if($order->courier_provider)
                <p style="margin:2px 0;">Courier: <strong>{{ ucfirst($order->courier_provider) }}</strong></p>
                <p style="margin:2px 0;">Tracking: <strong>{{ $order->courier_tracking_code }}</strong></p>
            @endif
        </div>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>SKU</th>
                <th style="text-align:right;">Unit Price</th>
                <th style="text-align:center;">Qty</th>
                <th style="text-align:right;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>
                    <strong>{{ $item->product_name }}</strong>
                    @if($item->variant_title)<br><span style="color:#6B7280;font-size:10px;">{{ $item->variant_title }}</span>@endif
                </td>
                <td>{{ $item->sku ?? '-' }}</td>
                <td style="text-align:right;">৳{{ number_format((float)$item->unit_price) }}</td>
                <td style="text-align:center;">{{ $item->quantity }}</td>
                <td style="text-align:right;">৳{{ number_format((float)$item->line_total) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td style="text-align:right;">৳{{ number_format((float)$order->subtotal) }}</td></tr>
        @if((float)$order->discount_amount > 0)
        <tr><td>Discount {{ $order->coupon_code ? "({$order->coupon_code})" : '' }}</td><td style="text-align:right;color:#16A34A;">-৳{{ number_format((float)$order->discount_amount) }}</td></tr>
        @endif
        <tr><td>Delivery Charge</td><td style="text-align:right;">৳{{ number_format((float)$order->delivery_charge) }}</td></tr>
        <tr><td><strong>Grand Total</strong></td><td style="text-align:right;"><strong>৳{{ number_format((float)$order->total_amount) }}</strong></td></tr>
        <tr><td>Paid Amount</td><td style="text-align:right;color:#16A34A;">৳{{ number_format((float)$order->paid_amount) }}</td></tr>
        <tr class="grand"><td>COD Due</td><td style="text-align:right;color:#EA580C;">৳{{ number_format((float)$order->due_amount) }}</td></tr>
    </table>

    @if($order->order_note)
        <p style="margin-top:16px;padding:8px 12px;background:#F8F9FA;border-left:3px solid #F97316;"><strong>Order Note:</strong> {{ $order->order_note }}</p>
    @endif

    <div class="footer">
        Thank you for shopping with {{ $store['store_name'] ?? 'TechHaat BD' }}! Keep this invoice for warranty claims.
    </div>
</body>
</html>
