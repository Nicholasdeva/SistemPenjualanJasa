@extends('layouts.app')

@section('title', 'Kelola User')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Kelola User</h1>
        <p class="text-secondary small mb-0">Kelola akun pembeli dan penjual: tambah, ubah data, nonaktifkan, atau hapus.</p>
    </div>
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
        <i class="bi bi-person-plus me-1"></i>Tambah User
    </a>
</div>

@php
    $stats = [
        ['Semua user', $counts['all'], 'bi-people', ''],
        ['Pembeli', $counts['buyer'], 'bi-bag', 'sky'],
        ['Penjual', $counts['seller'], 'bi-shop', 'green'],
        ['Nonaktif', $counts['inactive'], 'bi-person-slash', 'rose'],
    ];
@endphp

<div class="row g-3 mb-4">
    @foreach ($stats as [$label, $value, $icon, $tone])
        <div class="col-6 col-xl-3">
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

<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-center" id="userFilter">
            <div class="col-12 col-lg">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama atau email" aria-label="Cari user">
                </div>
            </div>
            <div class="col-6 col-lg-auto">
                <select name="role" class="form-select" aria-label="Filter peran">
                    <option value="">Semua peran</option>
                    <option value="buyer" @selected($role === 'buyer')>Pembeli</option>
                    <option value="seller" @selected($role === 'seller')>Penjual</option>
                </select>
            </div>
            <div class="col-6 col-lg-auto">
                <select name="status" class="form-select" aria-label="Filter status">
                    <option value="">Semua status</option>
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                </select>
            </div>
            @if ($search !== '' || $role || $status)
                <div class="col-12 col-lg-auto">
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-x-lg me-1"></i>Reset
                    </a>
                </div>
            @endif
        </form>
    </div>

    @if ($users->isEmpty())
        <div class="p-4">
            <x-empty-state title="Tidak ada user" description="Belum ada akun yang cocok dengan pencarian atau filter ini." icon="bi-people" />
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>User</th>
                        <th>Peran</th>
                        <th>Aktivitas</th>
                        <th>Terdaftar</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td style="min-width: 220px;">
                                <div class="d-flex align-items-center gap-2">
                                    @if ($user->avatarSrc())
                                        <img src="{{ $user->avatarSrc() }}" alt="" class="rounded-circle object-fit-cover" width="34" height="34">
                                    @else
                                        <span class="avatar-circle">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                    @endif
                                    <div class="lh-sm">
                                        <div class="fw-semibold text-dark">{{ $user->name }}</div>
                                        <div class="small text-secondary">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($user->role === 'seller')
                                    <span class="badge text-bg-primary">Penjual</span>
                                    @if ($user->sellerProfile?->is_verified)
                                        <i class="bi bi-patch-check-fill text-primary ms-1" title="Terverifikasi"></i>
                                    @endif
                                @else
                                    <span class="badge text-bg-light">Pembeli</span>
                                @endif
                            </td>
                            <td class="small text-secondary text-nowrap">
                                @if ($user->role === 'seller')
                                    {{ $user->services_count }} jasa
                                @else
                                    {{ $user->buyer_orders_count }} pesanan
                                @endif
                            </td>
                            <td class="small text-secondary text-nowrap">{{ $user->created_at?->format('d M Y') }}</td>
                            <td>
                                @if ($user->isBlocked())
                                    <span class="badge text-bg-danger" title="{{ $user->blocked_reason }}">Nonaktif</span>
                                @else
                                    <span class="badge text-bg-success">Aktif</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i><span class="d-none d-xl-inline ms-1">Edit</span>
                                </a>

                                @if ($user->isBlocked())
                                    <form method="POST" action="{{ route('admin.users.activate', $user) }}" class="d-inline"
                                          data-confirm="{{ $user->name }} bisa login kembali{{ $user->role === 'seller' ? ' dan jasanya tampil lagi di katalog' : '' }}." data-confirm-title="Aktifkan akun?" data-confirm-ok="Ya, aktifkan" data-confirm-icon="bi-person-check">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-outline-success" title="Aktifkan">
                                            <i class="bi bi-person-check"></i><span class="d-none d-xl-inline ms-1">Aktifkan</span>
                                        </button>
                                    </form>
                                @else
                                    <button type="button" class="btn btn-sm btn-outline-secondary" title="Nonaktifkan"
                                            data-bs-toggle="modal" data-bs-target="#deactivateModal"
                                            data-action="{{ route('admin.users.deactivate', $user) }}"
                                            data-name="{{ $user->name }}">
                                        <i class="bi bi-person-slash"></i><span class="d-none d-xl-inline ms-1">Nonaktifkan</span>
                                    </button>
                                @endif

                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="d-inline"
                                      data-confirm="Akun {{ $user->name }} akan dihapus permanen. Akun yang sudah punya jasa atau pesanan tidak bisa dihapus." data-confirm-title="Hapus user?" data-confirm-ok="Ya, hapus" data-confirm-icon="bi-trash3">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Hapus">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@if ($users->hasPages())
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <span class="small text-secondary">Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }} user</span>
        {{ $users->links('pagination::bootstrap-5') }}
    </div>
@endif

<div class="modal fade" id="deactivateModal" tabindex="-1" aria-labelledby="deactivateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" class="modal-content" id="deactivateForm">
            @csrf @method('PATCH')
            <div class="modal-header">
                <h2 class="modal-title h5" id="deactivateModalLabel">Nonaktifkan akun?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="small text-secondary">
                    Akun <strong id="deactivateName" class="text-dark"></strong> akan langsung keluar dan tidak bisa login.
                    Jika penjual, jasanya disembunyikan dari katalog.
                </p>
                <label for="blocked_reason" class="form-label small fw-semibold">Alasan (opsional)</label>
                <textarea id="blocked_reason" name="blocked_reason" rows="3" maxlength="500" class="form-control" placeholder="Contoh: akun duplikat"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger">Ya, nonaktifkan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Filter langsung jalan: dropdown saat dipilih, kolom cari setelah berhenti mengetik.
(function () {
    const form = document.getElementById('userFilter');
    form.querySelectorAll('select').forEach((s) => s.addEventListener('change', () => form.submit()));

    const search = form.querySelector('input[name="q"]');
    let timer;
    search.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => form.submit(), 500);
    });

    // Setelah halaman dimuat ulang, kursor kembali ke akhir kolom cari.
    if (search.value) {
        search.focus();
        search.setSelectionRange(search.value.length, search.value.length);
    }
})();

document.getElementById('deactivateModal').addEventListener('show.bs.modal', function (event) {
    const trigger = event.relatedTarget;
    document.getElementById('deactivateForm').action = trigger.dataset.action;
    document.getElementById('deactivateName').textContent = trigger.dataset.name;
    document.getElementById('blocked_reason').value = '';
});
</script>
@endpush
