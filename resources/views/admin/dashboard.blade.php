@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Dashboard Admin</h1>
    <p class="text-secondary small mb-0">Ringkasan aktivitas marketplace.</p>
</div>

@php
    $rupiah = fn ($n) => 'Rp' . number_format((float) $n, 0, ',', '.');
    $cards = [
        ['Total pengguna', $stats['users'], 'bi-people', null],
        ['Penjual belum terverifikasi', $stats['sellers_pending'], 'bi-person-check', route('admin.sellers.index')],
        ['Total jasa', $stats['services'], 'bi-grid', route('admin.services.index')],
        ['Total pesanan', $stats['orders'], 'bi-bag', null],
        ['Dana di escrow', $rupiah($stats['escrow_total']), 'bi-shield-lock', null],
        ['Penarikan menunggu', $stats['withdrawals_pending'], 'bi-cash-coin', route('admin.withdrawals.index')],
        ['Pendapatan platform', $rupiah($stats['platform_revenue']), 'bi-graph-up', route('admin.cashflow.index')],
        ['Total dana ditarik penjual', $rupiah($stats['withdrawn_total']), 'bi-bank', route('admin.cashflow.index')],
    ];
    $roleLabels = ['buyer' => 'Pembeli', 'seller' => 'Penjual', 'admin' => 'Admin'];
    $statusLabels = [
        'pending_payment' => 'Menunggu bayar', 'paid' => 'Dibayar', 'in_progress' => 'Dikerjakan',
        'delivered' => 'Dikirim', 'revision' => 'Revisi', 'completed' => 'Selesai',
        'disputed' => 'Sengketa', 'cancelled' => 'Dibatalkan',
    ];
@endphp

<div class="row g-3 mb-4">
    @foreach ($cards as [$label, $value, $icon, $link])
        <div class="col-sm-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="small text-secondary fw-medium">{{ $label }}</span>
                        <span class="icon-tile" style="width:36px;height:36px;font-size:1rem;"><i class="bi {{ $icon }}"></i></span>
                    </div>
                    <div class="fs-4 fw-semibold text-dark">{{ $value }}</div>
                    @if ($link)
                        <a href="{{ $link }}" class="small text-decoration-none">Lihat detail</a>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3">Pengguna per peran</h2>
                <table class="table table-sm mb-0">
                    <tbody>
                        @foreach ($roleLabels as $role => $label)
                            <tr>
                                <td class="text-secondary">{{ $label }}</td>
                                <td class="text-end fw-semibold">{{ $usersByRole[$role] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3">Pesanan per status</h2>
                @php $maxOrders = max(1, $ordersByStatus->max() ?? 1); @endphp
                @foreach ($statusLabels as $status => $label)
                    @php $count = $ordersByStatus[$status] ?? 0; @endphp
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <span class="small text-secondary" style="width: 120px;">{{ $label }}</span>
                        <div class="progress flex-grow-1" style="height: 8px;">
                            <div class="progress-bar" style="width: {{ round($count / $maxOrders * 100) }}%"></div>
                        </div>
                        <span class="small fw-semibold text-end" style="width: 28px;">{{ $count }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
