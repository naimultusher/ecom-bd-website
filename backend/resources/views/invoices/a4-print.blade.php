<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; color: #111827; background: #F3F4F6; margin: 0; padding: 24px; }
        .toolbar { max-width: 820px; margin: 0 auto 16px; display: flex; gap: 10px; justify-content: flex-end; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; border-radius: 10px; font-weight: 700; font-size: 13px; border: none; cursor: pointer; text-decoration: none; }
        .btn-orange { background: #F97316; color: #FFFFFF; }
        .btn-dark { background: #0B0B0B; color: #FFFFFF; }
        .btn-light { background: #FFFFFF; color: #111827; border: 1px solid #D1D5DB; }
        .sheet { max-width: 820px; margin: 0 auto; background: #FFFFFF; border-radius: 14px; padding: 36px; border: 1px solid #E5E7EB; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #F97316; padding-bottom: 18px; margin-bottom: 22px; }
        .brand { font-size: 26px; font-weight: 800; color: #0B0B0B; margin: 0; }
        .brand span { color: #F97316; }
        .muted { color: #6B7280; font-size: 12px; margin: 3px 0; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px; font-size: 13px; }
        .meta h4 { margin: 0 0 6px; font-size: 11px; letter-spacing: 0.06em; text-transform: uppercase; color: #6B7280; }
        .meta p { margin: 2px 0; }
        table.items { width: 100%; border-collapse: collapse; font-size: 13px; }
        table.items th { background: #0B0B0B; color: #FFFFFF; padding: 10px 12px; text-align: left; font-size: 12px; }
        table.items td { border-bottom: 1px solid #E5E7EB; padding: 11px 12px; vertical-align: top; }
        .right { text-align: right; }
        .center { text-align: center; }
        .totals { width: 300px; margin-left: auto; margin-top: 20px; border-collapse: collapse; font-size: 13px; }
        .totals td { padding: 6px 10px; }
        .totals .grand td { background: #FFF7ED; border-top: 2px solid #F97316; font-weight: 800; font-size: 16px; color: #EA580C; }
        .badge { display: inline-block; padding: 2px 9px; border-radius: 99px; font-size: 10px; font-weight: 700; background: #DCFCE7; color: #16A34A; text-transform: uppercase; }
        .note { margin-top: 20px; padding: 10px 14px; background: #F8F9FA; border-left: 3px solid #F97316; font-size: 12px; border-radius: 4px; }
        .footer { margin-top: 34px; padding-top: 14px; border-top: 1px solid #E5E7EB; text-align: center; font-size: 11px; color: #6B7280; }
        .barcode svg { height: 42px; width: auto; }
        @media print {
            body { background: #FFFFFF; padding: 0; }
            .toolbar { display: none; }
            .sheet { border: none; border-radius: 0; padding: 16px; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button class="btn btn-orange" onclick="window.print()">Print Invoice</button>
        <a class="btn btn-dark" href="{{ route('admin.invoices.a4', $order) }}" target="_blank">Download A4 PDF</a>
        <a class="btn btn-light" href="{{ route('admin.invoices.thermal', $order) }}" target="_blank">80mm Thermal POS</a>
        <a class="btn btn-light" href="{{ route('admin.invoices.bulk-labels', ['ids' => $order->id]) }}" target="_blank">Shipping Label</a>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <p class="brand">{{ $store['store_name'] ?? 'TechHaat BD' }}</p>
                <p class="muted">{{ $store['address'] ?? 'Dhaka, Bangladesh' }}</p>
                <p class="muted">Helpline: {{ $store['helpline'] ?? '' }} {{ !empty($store['email']) ? '• ' . $store['email'] : '' }}</p>
            </div>
            <div style="text-align:right;">
                <h2 style="margin:0;color:#F97316;font-size:22px;letter-spacing:0.04em;">INVOICE</h2>
                <p style="margin:4px 0;font-weight:800;font-size:15px;">#{{ $order->order_number }}</p>
                <p class="muted">Date: {{ $order->created_at->format('d M Y, h:i A') }}</p>
                <div class="barcode" style="margin-top:8px;">{!! $barcodeSvg !!}</div>
            </div>
        </div>

        <div class="meta">
            <div>
                <h4>Bill &amp; Ship To</h4>
                <p style="font-size:15px;font-weight:700;">{{ $order->customer_name }}</p>
                <p>Phone: <strong>{{ $order->customer_phone }}</strong></p>
                <p>{{ $order->shipping_address }}</p>
                <p>{{ $order->thana_name }}{{ $order->thana_name && $order->district_name ? ', ' : '' }}{{ $order->district_name }}</p>
            </div>
            <div style="text-align:right;">
                <h4>Order &amp; Courier Info</h4>
                <p>Order Status: <strong>{{ strtoupper($order->status->value) }}</strong></p>
                <p>Payment: <strong>{{ strtoupper($order->payment_method->value) }}</strong> <span class="badge">{{ strtoupper($order->payment_status->value) }}</span></p>
                @if($order->courier_provider)
                    <p>Courier: <strong>{{ strtoupper($order->courier_provider) }}</strong></p>
                    <p>Tracking: <strong>{{ $order->courier_tracking_code }}</strong></p>
                @endif
            </div>
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th style="width:40px;">#</th>
                    <th>Product</th>
                    <th>SKU</th>
                    <th class="right">Unit Price</th>
                    <th class="center">Qty</th>
                    <th class="right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>
                        <strong>{{ $item->product_name }}</strong>
                        @if($item->variant_title)<br><span class="muted">{{ $item->variant_title }}</span>@endif
                    </td>
                    <td>{{ $item->sku ?? '—' }}</td>
                    <td class="right">৳{{ number_format((float)$item->unit_price) }}</td>
                    <td class="center">{{ $item->quantity }}</td>
                    <td class="right"><strong>৳{{ number_format((float)$item->line_total) }}</strong></td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr><td>Subtotal</td><td class="right">৳{{ number_format((float)$order->subtotal) }}</td></tr>
            @if((float)$order->discount_amount > 0)
            <tr><td>Discount {{ $order->coupon_code ? "({$order->coupon_code})" : '' }}</td><td class="right" style="color:#16A34A;">-৳{{ number_format((float)$order->discount_amount) }}</td></tr>
            @endif
            <tr><td>Delivery Charge</td><td class="right">৳{{ number_format((float)$order->delivery_charge) }}</td></tr>
            <tr><td><strong>Grand Total</strong></td><td class="right"><strong>৳{{ number_format((float)$order->total_amount) }}</strong></td></tr>
            <tr><td>Paid Amount</td><td class="right" style="color:#16A34A;">৳{{ number_format((float)$order->paid_amount) }}</td></tr>
            <tr class="grand"><td>COD Due</td><td class="right">৳{{ number_format((float)$order->due_amount) }}</td></tr>
        </table>

        @if($order->order_note)
            <div class="note"><strong>Order Note:</strong> {{ $order->order_note }}</div>
        @endif

        <div class="footer">
            Thank you for shopping with {{ $store['store_name'] ?? 'TechHaat BD' }}! Please keep this invoice for warranty claims.
        </div>
    </div>
</body>
</html>
