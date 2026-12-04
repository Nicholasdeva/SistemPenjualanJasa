@extends('layouts.app')

@section('title', 'Kode Promo')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Kode Promo</h1>
        <p class="text-secondary small mb-0">Pembeli yang checkout dalam rentang tanggal promo dan memasukkan kodenya mendapat potongan harga. Potongan ditanggung platform, pendapatan penjual tetap.</p>
    </div>
    <a href="{{ route('admin.promos.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Tambah Kode Promo
    </a>
</div>

@php
    $stats = [
        ['Total kode promo', $counts['all'], 'bi-ticket-perforated', ''],
        ['Berlaku hari ini', $counts['running'], 'bi-calendar-check', 'green'],
        ['Total pemakaian', $counts['used'], 'bi-receipt', 'amber'],
    ];
@endphp

<div class="row g-3 mb-4">
    @foreach ($stats as [$label, $value, $icon, $tone])
        <div class="col-sm-4">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="icon-tile {{ $tone }}"><i class="bi {{ $icon }}"></i></span>
                    <div>
                        <div class="small text-secondary">{{ $label }}</div>
                        <div class="fs-5 fw-semibold text-dark lh-sm">{{ $value }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

@if ($promos->isEmpty())
    <x-empty-state title="Belum ada kode promo" description="Buat kode promo pertama untuk memberi potongan harga kepada pembeli."
                   icon="bi-ticket-perforated" action-text="Tambah Kode Promo" :action-url="route('admin.promos.create')" />
@else
    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Diskon</th>
                        <th>Periode</th>
                        <th>Terpakai</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($promos as $promo)
                        @php
                            $label = $promo->statusLabel();
                            $badge = match ($label) {
                                'Berlaku'   => 'text-bg-success',
                                'Terjadwal' => 'text-bg-info',
                                'Nonaktif'  => 'text-bg-secondary',
                                default     => 'text-bg-warning',
                            };
                        @endphp
                        <tr>
                            <td style="min-width: 180px;">
                                <span class="badge text-bg-light font-monospace fs-6 fw-semibold">{{ $promo->code }}</span>
                                @if ($promo->description)
                                    <div class="small text-secondary mt-1">{{ $promo->description }}</div>
                                @endif
                            </td>
                            <td class="text-nowrap fw-medium">{{ $promo->discountLabel() }}</td>
                            <td class="small text-nowrap">{{ $promo->starts_at->format('d M Y') }} &ndash; {{ $promo->ends_at->format('d M Y') }}</td>
                            <td class="text-nowrap">{{ $promo->used_count }}<span class="text-secondary">{{ $promo->usage_limit ? ' / ' . $promo->usage_limit : ' / ∞' }}</span></td>
                            <td><span class="badge {{ $badge }}">{{ $label }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.promos.edit', $promo) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i><span class="d-none d-xl-inline ms-1">Edit</span>
                                </a>
                                <form method="POST" action="{{ route('admin.promos.toggle', $promo) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm {{ $promo->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}" title="{{ $promo->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                        <i class="bi {{ $promo->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                        <span class="d-none d-xl-inline ms-1">{{ $promo->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                    </button>
                                </form>
                                @if ($promo->used_count === 0)
                                    <form method="POST" action="{{ route('admin.promos.destroy', $promo) }}" class="d-inline"
                                          data-confirm="Kode promo {{ $promo->code }} akan dihapus permanen." data-confirm-title="Hapus kode promo?" data-confirm-ok="Ya, hapus" data-confirm-icon="bi-trash3">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash3"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($promos->hasPages())
        <div class="mt-3">{{ $promos->links('pagination::bootstrap-5') }}</div>
    @endif
@endif
@endsection
