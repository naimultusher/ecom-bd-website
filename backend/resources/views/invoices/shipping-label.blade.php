<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bulk Shipping Labels</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 12px; background: #F8F9FA; }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
        .label { background: #fff; border: 2px solid #0B0B0B; border-radius: 8px; padding: 14px; page-break-inside: avoid; }
        .top { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #F97316; padding-bottom: 8px; margin-bottom: 8px; }
        .cod-box { background: #FFF7ED; border: 1.5px solid #F97316; padding: 6px 10px; border-radius: 6px; font-weight: bold; text-align: center; margin-top: 8px; }
        @media print { body { background: #fff; padding: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <button class="no-print" onclick="window.print()" style="background:#F97316;color:#fff;border:none;padding:10px 18px;border-radius:8px;font-weight:bold;cursor:pointer;margin-bottom:12px;">Print All Labels</button>
    <div class="grid">
        @foreach($orders as $order)
        <div class="label">
            <div class="top">
                <strong style="font-size:16px;">{{ $store['store_name'] ?? 'TechHaat BD' }}</strong>
                <span style="font-weight:bold;color:#F97316;">#{{ $order->order_number }}</span>
            </div>
            <div style="text-align:center;margin-bottom:6px;">{!! $barcodes[$order->id] ?? '' !!}</div>
            <div><strong>TO:</strong> {{ $order->customer_name }}</div>
            <div><strong>PHONE:</strong> {{ $order->customer_phone }}</div>
            <div><strong>ADDRESS:</strong> {{ $order->shipping_address }}, {{ $order->thana_name }}, {{ $order->district_name }}</div>
            @if($order->courier_tracking_code)
            <div style="margin-top:4px;"><strong>COURIER:</strong> {{ strtoupper($order->courier_provider) }} | {{ $order->courier_tracking_code }}</div>
            @endif
            <div class="cod-box">COD DUE: ৳{{ number_format((float)$order->due_amount) }} | Items: {{ $order->items->sum('quantity') }}</div>
        </div>
        @endforeach
    </div>
</body>
</html>
