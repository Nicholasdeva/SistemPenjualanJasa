<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CashFlowController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date', 'after_or_equal:from'],
        ], ['to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);

        $from = $request->filled('from') ? Carbon::parse($request->input('from'))->startOfDay() : now()->startOfMonth();
        $to   = $request->filled('to') ? Carbon::parse($request->input('to'))->endOfDay() : now()->endOfDay();

        // Dana masuk: pembayaran yang lunas (dihitung dari paid_at).
        $inflows = Payment::with('order:id,invoice_no,buyer_id', 'order.buyer:id,name')
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$from, $to])
            ->get()
            ->map(fn ($p) => [
                'date'   => $p->paid_at,
                'type'   => 'in',
                'label'  => 'Pembayaran ' . ($p->order->invoice_no ?? '-'),
                'party'  => $p->order->buyer->name ?? '-',
                'amount' => (float) $p->amount,
            ]);

        // Dana keluar: penarikan yang disetujui (dihitung dari waktu diproses).
        $outflows = Withdrawal::with('seller:id,name')
            ->where('status', 'approved')
            ->whereBetween('updated_at', [$from, $to])
            ->get()
            ->map(fn ($w) => [
                'date'   => $w->updated_at,
                'type'   => 'out',
                'label'  => 'Penarikan ke ' . $w->bank_account,
                'party'  => $w->seller->name ?? '-',
                'amount' => (float) $w->amount,
            ]);

        $rows = $inflows->concat($outflows)->sortByDesc('date')->values();

        $totals = [
            'in'  => $inflows->sum('amount'),
            'out' => $outflows->sum('amount'),
        ];
        $totals['net'] = $totals['in'] - $totals['out'];

        return view('admin.cashflow.index', compact('rows', 'totals', 'from', 'to'));
    }
}
