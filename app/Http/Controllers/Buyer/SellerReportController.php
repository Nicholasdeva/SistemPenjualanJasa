<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Buyer\StoreSellerReportRequest;
use App\Models\SellerReport;
use App\Models\User;

class SellerReportController extends Controller
{
    public function store(StoreSellerReportRequest $request, User $seller)
    {
        abort_unless($seller->role === 'seller', 404);

        $exists = SellerReport::where('reporter_id', $request->user()->id)
            ->where('seller_id', $seller->id)
            ->where('status', SellerReport::STATUS_OPEN)
            ->exists();

        if ($exists) {
            return back()->with('warning', 'Laporanmu untuk penjual ini masih diproses admin.');
        }

        SellerReport::create($request->validated() + [
            'reporter_id' => $request->user()->id,
            'seller_id'   => $seller->id,
        ]);

        return back()->with('success', 'Laporan terkirim. Admin akan meninjaunya.');
    }
}
