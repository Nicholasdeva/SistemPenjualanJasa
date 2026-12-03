<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Buyer\ReviewRequest;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function create(Request $request, int $order = 0)
    {
        if ($order <= 0) {
            return redirect()->route('buyer.reviews.index');
        }

        $order = Order::with(['servicePackage.service.category', 'servicePackage.service.seller', 'review'])
            ->findOrFail($order);

        abort_unless((int) $order->buyer_id === (int) $request->user()->id, 403);

        if ($order->status !== 'completed' || $order->review) {
            return redirect()
                ->route('buyer.orders.index')
                ->with('info', 'Ulasan hanya bisa diberikan satu kali untuk pesanan yang sudah selesai.');
        }

        $service = $order->servicePackage?->service;

        $orderSummary = [
            'id'            => $order->id,
            'invoice_no'    => $order->invoice_no,
            'service_title' => $service?->title ?? '-',
            'category'      => $service?->category?->name ?? '-',
            'tier_name'     => $order->servicePackage?->tier_name ?? '-',
            'seller_name'   => $service?->seller?->name ?? '-',
            'total_price'   => (float) $order->total_price,
            'completed_at'  => $order->updated_at?->format('d M Y, H:i') ?? '-',
        ];

        return view('buyer.reviews.create', compact('orderSummary'));
    }

    public function store(ReviewRequest $request, int $order = 0)
    {
        $data = $request->validated();

        $created = DB::transaction(function () use ($order, $data) {
            $locked = Order::with('servicePackage')->whereKey($order)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'completed' || Review::where('order_id', $locked->id)->exists()) {
                return false;
            }

            Review::create([
                'order_id'   => $locked->id,
                'service_id' => $locked->servicePackage->service_id,
                'rating'     => $data['rating'],
                'comment'    => $data['comment'],
            ]);

            return true;
        });

        if (! $created) {
            return redirect()
                ->route('buyer.orders.index')
                ->with('info', 'Ulasan hanya bisa diberikan satu kali untuk pesanan yang sudah selesai.');
        }

        return redirect()
            ->route('buyer.orders.index')
            ->with('status', "Terima kasih! Ulasan {$data['rating']} bintang berhasil dikirim.");
    }
}