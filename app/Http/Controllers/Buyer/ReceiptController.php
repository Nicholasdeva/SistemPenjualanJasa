<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

/**
 * Kuitansi pembelian: bukti pembayaran untuk setiap pesanan yang sudah dibayar.
 * Ditampilkan sebagai halaman siap cetak; pembeli bisa mencetak atau menyimpannya sebagai PDF dari browser.
 */
class ReceiptController extends Controller
{
    public function show(Request $request, Order $order)
    {
        abort_unless((int) $order->buyer_id === (int) $request->user()->id, 403);

        $payment = $order->payments()
            ->whereNotNull('paid_at')
            ->latest('paid_at')
            ->first();

        abort_if($payment === null, 404, 'Kuitansi tersedia setelah pesanan dibayar.');

        $order->load(['buyer', 'servicePackage.service.seller', 'servicePackage.service.category', 'promoCode']);

        return view('buyer.orders.receipt', [
            'order'   => $order,
            'payment' => $payment,
            'seller'  => $order->resolvedSeller(),
        ]);
    }
}
