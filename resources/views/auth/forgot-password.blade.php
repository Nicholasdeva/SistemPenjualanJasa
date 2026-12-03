@extends('layouts.auth')

@section('title', 'Lupa Password')

@section('content')
<div class="auth-head">
    <h1>Lupa password?</h1>
    <p>Masukkan email akunmu. Kami kirim tautan untuk membuat password baru.</p>
</div>

<form method="POST" action="{{ route('password.email') }}" novalidate>
    @csrf
    <div class="field mb-4">
        <label for="email">Email <span class="text-danger">*</span></label>
        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
               value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" required autofocus>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <button type="submit" class="btn btn-primary btn-submit w-100">Kirim tautan reset</button>
</form>

<p class="auth-switch">Ingat password? <a href="{{ route('login') }}">Kembali masuk</a></p>
@endsection
