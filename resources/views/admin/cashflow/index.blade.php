@extends('layouts.app')

@section('title', 'Arus Kas')

@php $rupiah = fn ($n) => 'Rp' . number_format((float) $n, 0, ',', '.'); @endphp

@section('content')
<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Arus Kas</h1>
    <p class="text-secondary small mb-0">Dana masuk dari pembayaran pembeli dan dana keluar dari penarikan penjual.</p>
</div>

<form method="GET" action="{{ route('admin.cashflow.index') }}" class="card mb-4">
    <div class="card-body d-flex flex-wrap align-items-end gap-3">
        <div>
            <label for="from" class="form-label small fw-semibold">Dari tanggal</label>
            <input type="date" id="from" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control @error('from') is-invalid @enderror">
        </div>
        <div>
            <label for="to" class="form-label small fw-semibold">Sampai tanggal</label>
            <input type="date" id="to" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control @error('to') is-invalid @enderror">
            @error('to')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary">Terapkan</button>
        <a href="{{ route('admin.cashflow.index') }}" class="btn btn-outline-secondary">Bulan ini</a>
    </div>
</form>

<div class="row g-3 mb-4">
    @foreach ([['Dana masuk', $totals['in'], 'text-success'], ['Dana keluar', $totals['out'], 'text-danger'], ['Selisih', $totals['net'], 'text-dark']] as [$label, $value, $class])
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body p-4">
                    <div class="small text-secondary fw-medium mb-1">{{ $label }}</div>
                    <div class="fs-4 fw-semibold {{ $class }}">{{ $rupiah($value) }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

@if ($rows->isEmpty())
    <x-empty-state title="Tidak ada transaksi" description="Belum ada dana masuk atau keluar pada rentang tanggal ini." icon="bi-cash-stack" />
@else
    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Pihak</th>
                        <th class="text-end">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td class="text-nowrap small text-secondary">{{ $row['date']?->format('d M Y, H:i') }}</td>
                            <td>
                                <span class="badge {{ $row['type'] === 'in' ? 'text-bg-success' : 'text-bg-danger' }} me-1">{{ $row['type'] === 'in' ? 'Masuk' : 'Keluar' }}</span>
                                {{ $row['label'] }}
                            </td>
                            <td>{{ $row['party'] }}</td>
                            <td class="text-end text-nowrap fw-semibold {{ $row['type'] === 'in' ? 'text-success' : 'text-danger' }}">
                                {{ $row['type'] === 'in' ? '+' : '-' }}{{ $rupiah($row['amount']) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
