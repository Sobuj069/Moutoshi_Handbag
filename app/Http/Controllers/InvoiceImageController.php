<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\InvoiceImageService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InvoiceImageController extends Controller
{
    public function show(Request $request, string $orderNumber, string $signature, InvoiceImageService $invoiceImageService): Response
    {
        $order = Order::with('items')
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        if (! $invoiceImageService->verifySignature($order, $signature)) {
            abort(403, 'Invalid invoice signature.');
        }

        $png = $invoiceImageService->renderPng($order);
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => "{$disposition}; filename=\"Invoice-{$order->order_number}.png\"",
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}
