<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    private const FILTERS = [
        'all'             => 'Semua',
        'pending_payment' => 'Menunggu Bayar',
        'active'          => 'Sedang Berjalan',
        'completed'       => 'Selesai',
        'other'           => 'Sengketa / Batal',
    ];

    public function index(Request $request)
    {
        $buyerId = $request->user()->id;
        $requested = (string) $request->query('status', 'all');
        $filter = array_key_exists($requested, self::FILTERS) ? $requested : 'all';

        $base = Order::query()->where('buyer_id', $buyerId);

        $counts = [
            'all'             => (clone $base)->count(),
            'pending_payment' => (clone $base)->whereIn('status', ['pending_payment', 'pending'])->count(),
            'active'          => (clone $base)->whereIn('status', ['paid', 'in_progress', 'delivered', 'revision'])->count(),
            'completed'       => (clone $base)->where('status', 'completed')->count(),
            'other'           => (clone $base)->whereIn('status', ['disputed', 'cancelled'])->count(),
        ];

        $orders = (clone $base)
            ->with(['servicePackage.service.seller:id,name', 'review'])
            ->withExists(['payments as has_receipt' => fn ($q) => $q->whereNotNull('paid_at')])
            ->when($filter === 'pending_payment', fn ($q) => $q->whereIn('status', ['pending_payment', 'pending']))
            ->when($filter === 'active', fn ($q) => $q->whereIn('status', ['paid', 'in_progress', 'delivered', 'revision']))
            ->when($filter === 'completed', fn ($q) => $q->where('status', 'completed'))
            ->when($filter === 'other', fn ($q) => $q->whereIn('status', ['disputed', 'cancelled']))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('buyer.orders.index', [
            'orders'  => $orders,
            'filter'  => $filter,
            'filters' => self::FILTERS,
            'counts'  => $counts,
        ]);
    }

    /** Batalkan pesanan yang belum dibayar. */
    public function cancel(Request $request, Order $order)
    {
        abort_unless((int) $order->buyer_id === (int) $request->user()->id, 403);

        $cancelled = DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['pending_payment', 'pending'], true)) {
                return false;
            }

            $locked->status = 'cancelled';
            $locked->save();
            $locked->payments()->where('status', 'pending')->update(['status' => 'failed']);

            return true;
        });

        if (! $cancelled) {
            return back()->with('warning', 'Hanya pesanan yang belum dibayar yang dapat dibatalkan.');
        }

        return back()->with('status', "Pesanan {$order->invoice_no} telah dibatalkan.");
    }
}