@extends('layouts.app')

@php
    $isEdit  = $user->exists;
    $profile = $user->sellerProfile;
    $role    = old('role', $user->role ?? 'buyer');
@endphp

@section('title', $isEdit ? 'Edit User' : 'Tambah User')

@section('content')
<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-1">
            <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}" class="text-decoration-none">Kelola User</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $isEdit ? 'Edit' : 'Tambah' }}</li>
        </ol>
    </nav>
    <h1 class="h4 fw-bold mb-1">{{ $isEdit ? 'Edit User' : 'Tambah User' }}</h1>
    <p class="text-secondary small mb-0">
        {{ $isEdit ? 'Ubah data akun ' . $user->name . '. Kosongkan password jika tidak ingin menggantinya.' : 'Buat akun pembeli atau penjual baru.' }}
    </p>
</div>

@if ($errors->any())
    <x-alert type="danger" title="Periksa kembali isian berikut:">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </x-alert>
@endif

<form method="POST" action="{{ $isEdit ? route('admin.users.update', $user) : route('admin.users.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    @if ($isEdit)
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="avatar-circle" style="width:48px;height:48px;font-size:1.1rem;">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div class="lh-sm">
                    <div class="fw-semibold text-dark">{{ $user->name }}</div>
                    <div class="small text-secondary">{{ $user->email }}</div>
                </div>
            </div>
            <dl class="row small mb-0">
                <dt class="col-5 col-md-2 text-secondary fw-normal">Status</dt>
                <dd class="col-7 col-md-10">
                    @if ($user->isBlocked())
                        <span class="badge text-bg-danger">Nonaktif</span>
                    @else
                        <span class="badge text-bg-success">Aktif</span>
                    @endif
                </dd>
                <dt class="col-5 col-md-2 text-secondary fw-normal">Terdaftar</dt>
                <dd class="col-7 col-md-10">{{ $user->created_at?->format('d M Y') }}</dd>
                @if ($user->isBlocked() && $user->blocked_reason)
                    <dt class="col-12 text-secondary fw-normal">Alasan nonaktif</dt>
                    <dd class="col-12 mb-0">{{ $user->blocked_reason }}</dd>
                @endif
            </dl>
        </div>
    </div>
    @endif

    <div class="card mb-4">
        <div class="card-header fw-semibold">Data Akun</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}"
                           class="form-control @error('name') is-invalid @enderror" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}"
                           class="form-control @error('email') is-invalid @enderror" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <span class="form-label small fw-semibold d-block">Peran <span class="text-danger">*</span></span>
                    <div class="row g-2">
                        @foreach (['buyer' => ['Pembeli', 'Memesan jasa di marketplace', 'bi-bag'], 'seller' => ['Penjual', 'Menawarkan jasa, perlu verifikasi', 'bi-shop']] as $value => [$label, $hint, $icon])
                            <div class="col-sm-6">
                                <input type="radio" class="btn-check" name="role" id="role_{{ $value }}" value="{{ $value }}" @checked($role === $value) autocomplete="off">
                                <label class="btn btn-outline-primary w-100 text-start d-flex align-items-center gap-2 py-2" for="role_{{ $value }}">
                                    <i class="bi {{ $icon }} fs-5"></i>
                                    <span class="lh-sm">
                                        <span class="d-block fw-semibold">{{ $label }}</span>
                                        <span class="d-block small opacity-75 fw-normal">{{ $hint }}</span>
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    @error('role')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header fw-semibold">{{ $isEdit ? 'Ganti Password' : 'Password' }}</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="password" class="form-label small fw-semibold">
                        Password {!! $isEdit ? '<span class="text-secondary fw-normal">(opsional)</span>' : '<span class="text-danger">*</span>' !!}
                    </label>
                    <input type="password" id="password" name="password" minlength="8" autocomplete="new-password"
                           class="form-control @error('password') is-invalid @enderror" @required(! $isEdit)>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Minimal 8 karakter.</div>
                </div>
                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password"
                           class="form-control" @required(! $isEdit)>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4 {{ $role === 'seller' ? '' : 'd-none' }}" id="sellerFields">
        <div class="card-header fw-semibold">Data Penjual</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="ktp_number" class="form-label small fw-semibold">Nomor KTP</label>
                    <input type="text" id="ktp_number" name="ktp_number" inputmode="numeric" maxlength="16"
                           value="{{ old('ktp_number', $profile?->ktp_number) }}"
                           class="form-control @error('ktp_number') is-invalid @enderror" placeholder="16 digit">
                    @error('ktp_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6"></div>
                <div class="col-md-6">
                    <label for="bank_name" class="form-label small fw-semibold">Nama Bank</label>
                    <input type="text" id="bank_name" name="bank_name" maxlength="50"
                           value="{{ old('bank_name', $profile?->bank_name) }}"
                           class="form-control @error('bank_name') is-invalid @enderror" placeholder="BCA, Mandiri, BRI, ...">
                    @error('bank_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="bank_account" class="form-label small fw-semibold">Nomor Rekening</label>
                    <input type="text" id="bank_account" name="bank_account" inputmode="numeric" maxlength="30"
                           value="{{ old('bank_account', $profile?->bank_account) }}"
                           class="form-control @error('bank_account') is-invalid @enderror">
                    @error('bank_account')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_verified" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_verified" name="is_verified" value="1"
                               @checked(old('is_verified', $profile?->is_verified))>
                        <label class="form-check-label small" for="is_verified">Penjual terverifikasi (jasanya tampil di katalog)</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check2 me-1"></i>{{ $isEdit ? 'Simpan Perubahan' : 'Tambah User' }}
        </button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const box = document.getElementById('sellerFields');
    const sync = () => box.classList.toggle('d-none', document.querySelector('input[name="role"]:checked')?.value !== 'seller');
    document.querySelectorAll('input[name="role"]').forEach((r) => r.addEventListener('change', sync));
    sync();
})();
</script>
@endpush
