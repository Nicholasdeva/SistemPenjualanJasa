@extends('layouts.auth')

@section('title', 'Daftar')

@section('content')
@php $selectedRole = old('role', request('role', 'buyer')); @endphp

<div class="auth-head">
    <h1>Buat akun <span class="wordmark"><span class="wm-a">Marketplace</span><span class="wm-b">Jasa</span></span></h1>
    <p>Gratis, cukup satu menit.</p>
</div>

<form method="POST" action="{{ route('register') }}" novalidate>
    @csrf

    <div class="field">
        <label>Saya ingin <span class="text-danger">*</span></label>
        <div class="role-pick">
            <input type="radio" name="role" id="role-buyer" value="buyer" @checked($selectedRole === 'buyer')>
            <label for="role-buyer">
                <span class="t">Mencari jasa</span>
                <span class="d">Daftar sebagai pembeli</span>
            </label>

            <input type="radio" name="role" id="role-seller" value="seller" @checked($selectedRole === 'seller')>
            <label for="role-seller">
                <span class="t">Menjual jasa</span>
                <span class="d">Daftar sebagai penjual</span>
            </label>
        </div>
        @error('role')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="field">
        <label for="name">Nama lengkap <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
               value="{{ old('name') }}" placeholder="Nama sesuai KTP" autocomplete="name" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="field">
        <label for="email">Email <span class="text-danger">*</span></label>
        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
               value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" required>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="field">
        <label for="password">Password <span class="text-danger">*</span></label>
        <div class="pw-wrap">
            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                   placeholder="Minimal 8 karakter" autocomplete="new-password" required>
            <button type="button" class="pw-toggle" data-target="password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
        </div>
        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="field mb-4">
        <label for="password_confirmation">Ulangi password <span class="text-danger">*</span></label>
        <div class="pw-wrap">
            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                   placeholder="Ketik ulang password" autocomplete="new-password" required>
            <button type="button" class="pw-toggle" data-target="password_confirmation" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
        </div>
    </div>

    <button type="submit" class="btn btn-primary btn-submit w-100">Buat akun</button>
</form>

<p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
