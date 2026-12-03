@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
<div class="auth-head">
    <h1>Selamat datang kembali</h1>
    <p>Masuk untuk melanjutkan pesanan dan percakapanmu.</p>
</div>

<form method="POST" action="{{ route('login') }}" novalidate>
    @csrf

    <div class="field">
        <label for="email">Email <span class="text-danger">*</span></label>
        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
               value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" required autofocus>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="field">
        <div class="d-flex justify-content-between align-items-baseline">
            <label for="password">Password <span class="text-danger">*</span></label>
            <a href="{{ route('password.request') }}" class="link-sub">Lupa password?</a>
        </div>
        <div class="pw-wrap">
            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                   placeholder="Masukkan password" autocomplete="current-password" required>
            <button type="button" class="pw-toggle" data-target="password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
        </div>
        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="form-check mb-4">
        <input type="checkbox" class="form-check-input" id="remember" name="remember" @checked(old('remember'))>
        <label class="form-check-label" for="remember">Ingat saya di perangkat ini</label>
    </div>

    <button type="submit" class="btn btn-primary btn-submit w-100">Masuk</button>
</form>

<p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar gratis</a></p>
@endsection
