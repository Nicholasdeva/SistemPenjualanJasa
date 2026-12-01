<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SellerReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['open', 'blocked', 'dismissed'], true)
            ? $request->query('status') : 'open';

        $reports = SellerReport::with(['reporter:id,name', 'seller:id,name,email,blocked_at'])
            ->where('status', $status)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $sellerIds = $reports->pluck('seller_id')->unique();

        // Jumlah laporan terbuka per penjual, dan pesanan berjalan yang terdampak blokir.
        $openCounts = SellerReport::where('status', 'open')->whereIn('seller_id', $sellerIds)
            ->selectRaw('seller_id, count(*) as c')->groupBy('seller_id')->pluck('c', 'seller_id');

        $activeOrders = Order::whereIn('status', ['paid', 'in_progress', 'delivered', 'revision'])
            ->whereHas('servicePackage.service', fn ($q) => $q->whereIn('seller_id', $sellerIds))
            ->with('servicePackage.service:id,seller_id')->get()
            ->groupBy(fn ($o) => $o->servicePackage->service->seller_id)->map->count();

        $tabs = [
            'open'      => SellerReport::where('status', 'open')->count(),
            'blocked'   => SellerReport::where('status', 'blocked')->count(),
            'dismissed' => SellerReport::where('status', 'dismissed')->count(),
        ];

        return view('admin.reports.index', compact('reports', 'status', 'openCounts', 'activeOrders', 'tabs'));
    }

    public function block(Request $request, SellerReport $report)
    {
        $data = $request->validate([
            'blocked_reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'blocked_reason.required' => 'Tulis alasan pemblokiran.',
            'blocked_reason.min'      => 'Alasan minimal 10 karakter.',
        ]);

        $seller = $report->seller;
        abort_unless($seller && $seller->role === 'seller', 404);

        DB::transaction(function () use ($seller, $data, $request) {
            if (! $seller->isBlocked()) {
                $seller->forceFill([
                    'blocked_at'     => now(),
                    'blocked_reason' => $data['blocked_reason'],
                    'blocked_by'     => $request->user()->id,
                ])->save();
            }

            // Semua laporan terbuka untuk penjual ini ikut selesai.
            SellerReport::where('seller_id', $seller->id)->where('status', 'open')->update([
                'status'     => SellerReport::STATUS_BLOCKED,
                'admin_id'   => $request->user()->id,
                'handled_at' => now(),
            ]);
        });

        return back()->with('success', "Akun {$seller->name} diblokir. Jasanya disembunyikan dari katalog.");
    }

    public function dismiss(Request $request, SellerReport $report)
    {
        abort_unless($report->status === SellerReport::STATUS_OPEN, 404);

        $report->update([
            'status'     => SellerReport::STATUS_DISMISSED,
            'admin_id'   => $request->user()->id,
            'handled_at' => now(),
        ]);

        return back()->with('success', 'Laporan ditolak.');
    }
}
