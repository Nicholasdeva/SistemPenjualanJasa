@extends('layouts.app')

@section('title', 'Laporan Penjual')

@section('content')
<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Laporan Penjual</h1>
    <p class="text-secondary small mb-0">Tinjau laporan dari pembeli. Blokir akun penjual bila laporan terbukti.</p>
</div>

<ul class="nav nav-pills mb-3 gap-1">
    @foreach (['open' => 'Menunggu', 'blocked' => 'Diblokir', 'dismissed' => 'Ditolak'] as $key => $label)
        <li class="nav-item">
            <a class="nav-link py-1 {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.reports.index', ['status' => $key]) }}">
                {{ $label }} <span class="ms-1 opacity-75">{{ $tabs[$key] }}</span>
            </a>
        </li>
    @endforeach
</ul>

@if ($reports->isEmpty())
    <x-empty-state title="Tidak ada laporan" description="Belum ada laporan pada tab ini." icon="bi-flag" />
@else
    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Penjual</th>
                        <th>Alasan</th>
                        <th>Pelapor</th>
                        <th>Tanggal</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reports as $report)
                        @php $seller = $report->seller; @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $seller->name }}</div>
                                <div class="small text-secondary">{{ $seller->email }}</div>
                                @if (($openCounts[$report->seller_id] ?? 0) > 1 && $status === 'open')
                                    <span class="badge text-bg-warning mt-1">{{ $openCounts[$report->seller_id] }} laporan menunggu</span>
                                @endif
                                @if ($seller->isBlocked())
                                    <span class="badge text-bg-danger mt-1">Diblokir</span>
                                @endif
                            </td>
                            <td style="max-width: 360px;">
                                <div class="fw-medium">{{ $report->reasonLabel() }}</div>
                                <div class="small text-secondary">{{ $report->description }}</div>
                            </td>
                            <td class="text-nowrap">{{ $report->reporter->name ?? '-' }}</td>
                            <td class="text-nowrap small text-secondary">{{ $report->created_at->format('d M Y') }}</td>
                            <td class="text-end text-nowrap">
                                @if ($report->status === 'open')
                                    <form method="POST" action="{{ route('admin.reports.dismiss', $report) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-outline-secondary">Tolak</button>
                                    </form>
                                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#blockModal{{ $report->id }}">Blokir</button>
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

    <div class="mt-3">{{ $reports->links() }}</div>

    @foreach ($reports->where('status', 'open') as $report)
        <div class="modal fade" id="blockModal{{ $report->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('admin.reports.block', $report) }}" class="modal-content">
                    @csrf @method('PATCH')
                    <div class="modal-header gap-3">
                        <span class="modal-ico"><i class="bi bi-slash-circle"></i></span>
                        <div class="modal-head-text flex-grow-1">
                            <h2 class="modal-title">Blokir {{ $report->seller->name }}?</h2>
                            <p class="modal-sub">Tindakan ini langsung berlaku dan bisa dibuka lagi dari menu Penjual.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <ul class="small text-secondary ps-3">
                            <li>Penjual tidak bisa login dan jasanya hilang dari katalog.</li>
                            <li>Semua laporan menunggu untuk penjual ini ditandai selesai.</li>
                            @if (($activeOrders[$report->seller_id] ?? 0) > 0)
                                <li class="text-danger">Ada {{ $activeOrders[$report->seller_id] }} pesanan berjalan. Tangani lewat Dispute Center bila pembeli perlu refund.</li>
                            @endif
                        </ul>
                        <label class="form-label small fw-semibold" for="reason{{ $report->id }}">Alasan pemblokiran</label>
                        <textarea id="reason{{ $report->id }}" name="blocked_reason" rows="3" class="form-control" required minlength="10" maxlength="500"
                                  placeholder="Contoh: terbukti menipu pembeli pada pesanan INV-..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Ya, blokir akun</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endif
@endsection
