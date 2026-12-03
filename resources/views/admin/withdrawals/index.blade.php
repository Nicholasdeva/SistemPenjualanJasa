@extends('layouts.app')

@section('title', 'Penarikan Dana')

@php
    $statusLabel = [
        'pending'  => ['Menunggu', 'text-bg-warning'],
        'approved' => ['Disetujui', 'text-bg-success'],
        'rejected' => ['Ditolak', 'text-bg-danger'],
    ];
@endphp

@section('content')
<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Penarikan Dana</h1>
    <p class="text-secondary small mb-0">Permintaan pencairan saldo dari penjual.</p>
</div>

@if ($withdrawals->isEmpty())
    <x-empty-state title="Belum ada permintaan" description="Belum ada permintaan penarikan dana dari penjual." icon="bi-cash-coin" />
@else
    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Penjual</th>
                        <th>Rekening</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($withdrawals as $withdrawal)
                        @php [$label, $class] = $statusLabel[$withdrawal->status] ?? [ucfirst($withdrawal->status), 'text-bg-secondary']; @endphp
                        <tr>
                            <td class="text-nowrap">{{ $withdrawal->created_at->format('d M Y') }}</td>
                            <td>{{ $withdrawal->seller->name ?? '-' }}</td>
                            <td class="text-secondary">{{ $withdrawal->bank_account }}</td>
                            <td class="mono text-nowrap">Rp{{ number_format($withdrawal->amount, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge {{ $class }}">{{ $label }}</span>
                                @if ($withdrawal->admin)
                                    <div class="small text-secondary mt-1">oleh {{ $withdrawal->admin->name }}</div>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($withdrawal->status === 'pending')
                                    <form action="{{ route('admin.withdrawals.process', $withdrawal) }}" method="POST" class="d-inline"
                                          data-confirm="Pastikan dana sudah ditransfer ke rekening penjual." data-confirm-title="Setujui penarikan?" data-confirm-ok="Ya, setujui" data-confirm-icon="bi-cash-coin">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-primary">Setujui</button>
                                    </form>
                                    <form action="{{ route('admin.withdrawals.reject', $withdrawal) }}" method="POST" class="d-inline"
                                          data-confirm="Nominal akan dikembalikan ke saldo penjual." data-confirm-title="Tolak penarikan?" data-confirm-ok="Ya, tolak" data-confirm-icon="bi-x-circle">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Tolak</button>
                                    </form>
                                @else
                                    <span class="small text-secondary">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
