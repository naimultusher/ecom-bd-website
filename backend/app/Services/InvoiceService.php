<?php

namespace App\Services;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Picqer\Barcode\BarcodeGeneratorSVG;

class InvoiceService
{
    public function __construct(protected IntegrationConfigService $configService) {}

    public function generateBarcodeSvg(string $code): string
    {
        $generator = new BarcodeGeneratorSVG();

        return $generator->getBarcode($code, $generator::TYPE_CODE_128, 1.5, 42);
    }

    public function storeInfo(): array
    {
        return $this->configService->getPublicConfig()['store'] ?? [
            'store_name' => 'TechHaat BD',
            'helpline' => '09678-001122',
            'email' => 'support@techhaatbd.com',
            'address' => 'Dhaka, Bangladesh',
        ];
    }

    public function renderA4Pdf(Order $order)
    {
        $order->loadMissing('items');

        return Pdf::loadView('invoices.a4', [
            'order' => $order,
            'store' => $this->storeInfo(),
            'barcodeSvg' => $this->generateBarcodeSvg($order->order_number),
        ])->setPaper('a4', 'portrait');
    }

    public function renderThermalPdf(Order $order)
    {
        $order->loadMissing('items');

        return Pdf::loadView('invoices.thermal-80mm', [
            'order' => $order,
            'store' => $this->storeInfo(),
            'barcodeSvg' => $this->generateBarcodeSvg($order->order_number),
        ])->setPaper([0, 0, 226.77, 620], 'portrait');
    }

    public function renderBulkLabelsHtml($orders): string
    {
        $store = $this->storeInfo();
        $barcodes = [];
        foreach ($orders as $order) {
            $order->loadMissing('items');
            $barcodes[$order->id] = $this->generateBarcodeSvg($order->order_number);
        }

        return view('invoices.shipping-label', compact('orders', 'store', 'barcodes'))->render();
    }
}
