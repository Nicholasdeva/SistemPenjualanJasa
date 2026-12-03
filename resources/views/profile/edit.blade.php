@extends('layouts.app')

@section('title', 'Edit Profil')

@section('content')
<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Edit Profil</h1>
    <p class="text-secondary small mb-0">Ubah nama, foto profil, dan password akun kamu.</p>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3">Data akun</h2>
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate>
                    @csrf @method('PUT')

                    <div class="d-flex align-items-center gap-3 mb-4">
                        @if ($user->avatar_url)
                            <img src="{{ str_starts_with($user->avatar_url, 'http') ? $user->avatar_url : asset('storage/' . $user->avatar_url) }}"
                                 alt="" class="rounded-circle object-fit-cover border" width="64" height="64">
                        @else
                            <span class="avatar-circle" style="width:64px;height:64px;font-size:1.5rem;">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        @endif
                        <div class="flex-grow-1">
                            <label for="avatar" class="form-label small fw-semibold mb-1">Foto profil</label>
                            <input type="file" id="avatar" name="avatar" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm @error('avatar') is-invalid @enderror">
                            @error('avatar')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">JPG, PNG, atau WEBP, maksimal 2 MB.</div>@enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="name" class="form-label small fw-semibold">Nama <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" value="{{ $user->email }}" class="form-control" disabled>
                        <div class="form-text">Email dipakai untuk login dan tidak bisa diubah.</div>
                    </div>

                    <button type="submit" class="btn btn-primary">Simpan profil</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3">Ganti password</h2>
                <form method="POST" action="{{ route('profile.password') }}" novalidate>
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label for="current_password" class="form-label small fw-semibold">Password saat ini <span class="text-danger">*</span></label>
                        <input type="password" id="current_password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password">
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label small fw-semibold">Password baru <span class="text-danger">*</span></label>
                        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">Minimal 8 karakter.</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label small fw-semibold">Ulangi password baru <span class="text-danger">*</span></label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn btn-outline-primary">Ganti password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
