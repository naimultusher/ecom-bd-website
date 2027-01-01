<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InvoiceController extends Controller
{
    public function print(Order $order, InvoiceService $invoiceService): Response
    {
        $order->loadMissing('items');

        return response(view('invoices.a4-print', [
            'order' => $order,
            'store' => $invoiceService->storeInfo(),
            'barcodeSvg' => $invoiceService->generateBarcodeSvg($order->order_number),
        ])->render(), 200)->header('Content-Type', 'text/html');
    }

    public function a4(Order $order, InvoiceService $invoiceService)
    {
        return $invoiceService->renderA4Pdf($order)->stream("invoice-{$order->order_number}.pdf");
    }

    public function thermal(Order $order, InvoiceService $invoiceService)
    {
        return $invoiceService->renderThermalPdf($order)->stream("receipt-{$order->order_number}.pdf");
    }

    public function bulkLabels(Request $request, InvoiceService $invoiceService): Response
    {
        $ids = array_filter(explode(',', (string) $request->query('ids', '')));
        $orders = Order::whereIn('id', $ids)->with('items')->latest()->get();

        return response($invoiceService->renderBulkLabelsHtml($orders), 200)
            ->header('Content-Type', 'text/html');
    }
}
