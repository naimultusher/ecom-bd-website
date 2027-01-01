<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt {{ $order->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; margin: 0; padding: 8px; color: #111; }
        .center { text-align: center; }
        .line { border-top: 1px dashed #333; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 2px 0; vertical-align: top; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
    </style>
</head>
<body>
    <div class="center">
        <div style="font-size:14px;font-weight:bold;">{{ $store['store_name'] ?? 'TechHaat BD' }}</div>
        <div>{{ $store['helpline'] ?? '' }}</div>
        <div>Order: <strong>{{ $order->order_number }}</strong></div>
        <div>{{ $order->created_at->format('d/m/Y H:i') }}</div>
        <div style="margin:4px 0;">{!! $barcodeSvg !!}</div>
    </div>
    <div class="line"></div>
    <div class="bold">{{ $order->customer_name }}</div>
    <div>Phone: {{ $order->customer_phone }}</div>
    <div>{{ $order->shipping_address }}, {{ $order->thana_name }}, {{ $order->district_name }}</div>
    <div class="line"></div>
    <table>
        @foreach($order->items as $item)
        <tr>
            <td>{{ $item->quantity }}x {{ $item->product_name }}@if($item->variant_title) ({{ $item->variant_title }})@endif</td>
            <td class="right">৳{{ number_format((float)$item->line_total) }}</td>
        </tr>
        @endforeach
    </table>
    <div class="line"></div>
    <table>
        <tr><td>Subtotal</td><td class="right">৳{{ number_format((float)$order->subtotal) }}</td></tr>
        @if((float)$order->discount_amount > 0)
        <tr><td>Discount</td><td class="right">-৳{{ number_format((float)$order->discount_amount) }}</td></tr>
        @endif
        <tr><td>Delivery</td><td class="right">৳{{ number_format((float)$order->delivery_charge) }}</td></tr>
        <tr class="bold"><td>Total</td><td class="right">৳{{ number_format((float)$order->total_amount) }}</td></tr>
        <tr><td>Paid</td><td class="right">৳{{ number_format((float)$order->paid_amount) }}</td></tr>
        <tr class="bold" style="font-size:11px;"><td>COD DUE</td><td class="right">৳{{ number_format((float)$order->due_amount) }}</td></tr>
    </table>
    <div class="line"></div>
    <div class="center">Thank you for shopping with us!</div>
</body>
</html>
