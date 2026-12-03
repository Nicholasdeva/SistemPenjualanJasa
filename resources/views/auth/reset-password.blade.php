@extends('layouts.auth')

@section('title', 'Reset Password')

@section('content')
<div class="auth-head">
    <h1>Buat password baru</h1>
    <p>Gunakan minimal 8 karakter yang belum pernah kamu pakai.</p>
</div>

<form method="POST" action="{{ route('password.update') }}" novalidate>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="field">
        <label for="email">Email <span class="text-danger">*</span></label>
        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
               value="{{ old('email', $email) }}" autocomplete="email" required>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="field">
        <label for="password">Password baru <span class="text-danger">*</span></label>
        <div class="pw-wrap">
            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                   placeholder="Minimal 8 karakter" autocomplete="new-password" required>
            <button type="button" class="pw-toggle" data-target="password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
        </div>
        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="field mb-4">
        <label for="password_confirmation">Ulangi password baru <span class="text-danger">*</span></label>
        <div class="pw-wrap">
            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                   placeholder="Ketik ulang password" autocomplete="new-password" required>
            <button type="button" class="pw-toggle" data-target="password_confirmation" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
        </div>
    </div>

    <button type="submit" class="btn btn-primary btn-submit w-100">Simpan password</button>
</form>

<p class="auth-switch"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
