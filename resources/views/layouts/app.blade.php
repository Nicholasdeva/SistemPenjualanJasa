<!DOCTYPE html>
<html lang="id" class="h-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}?v={{ filemtime(public_path('images/favicon.png')) }}">
    <title>@hasSection('title') @yield('title') @else MarketplaceJasa @endif</title>

    <!-- Bootstrap 5.3.3 CSS & Bootstrap Icons 1.11.3 (Dikunci: Bootstrap 5, tidak dicampur Tailwind) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Tema bersama (menimpa variabel Bootstrap, lihat public/css/theme.css) -->
    <link href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}" rel="stylesheet">

    @stack('styles')
</head>
@php
    $currentUser = auth()->user();
    $userRole = $currentUser->role ?? null;
    $showSidebar = auth()->check() && !View::hasSection('hide_sidebar');

    $roleLabel = match($userRole) {
        'buyer'  => ['text' => 'Pembeli', 'class' => 'text-bg-primary'],
        'seller' => ['text' => 'Penjual', 'class' => 'text-bg-success'],
        'admin'  => ['text' => 'Admin', 'class' => 'text-bg-warning'],
        default  => ['text' => 'Pengunjung', 'class' => 'text-bg-secondary'],
    };

    // Langsung ke dashboard sesuai peran, tanpa lewat redirect /dashboard
    $dashboardUrl = $userRole && Route::has($userRole . '.dashboard') ? route($userRole . '.dashboard') : null;
@endphp
<body class="d-flex flex-column h-100 {{ $showSidebar ? 'has-sidebar-layout' : '' }}">

@if ($showSidebar)
    <!-- Bar mobile-only untuk buka sidebar (desktop tanpa header atas) -->
    <header class="d-lg-none bg-white border-bottom sticky-top px-3 py-2 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#roleSidebarOffcanvas" aria-controls="roleSidebarOffcanvas" aria-label="Buka menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <a class="navbar-brand d-flex align-items-center gap-2 mb-0 text-decoration-none" href="{{ url('/') }}">
                <img src="{{ asset('images/logo.png') }}?v={{ filemtime(public_path('images/logo.png')) }}" alt="MaJa" style="height:34px;width:auto;border-radius:8px;">
                <span class="wordmark"><span class="wm-a">Marketplace</span><span class="wm-b">Jasa</span></span>
            </a>
        </div>
        <span class="badge {{ $roleLabel['class'] }}">{{ $roleLabel['text'] }}</span>
    </header>
@elseif (! View::hasSection('hide_header'))
    <!-- Top Navbar (halaman publik / tanpa sidebar) -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top app-navbar {{ View::hasSection('full_width') ? 'app-navbar-flat' : '' }}">
        <div class="container-fluid px-3 px-lg-4">
            <a class="navbar-brand d-flex align-items-center gap-2 me-lg-4" href="{{ url('/') }}">
                <img src="{{ asset('images/logo.png') }}?v={{ filemtime(public_path('images/logo.png')) }}" alt="MaJa" class="brand-logo" style="height:40px;width:auto;border-radius:10px;">
                <span class="wordmark"><span class="wm-a">Marketplace</span><span class="wm-b">Jasa</span></span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                <!-- Left Navbar Links (Berbeda per peran) -->
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-2 align-items-lg-center">
                    @unless (request()->routeIs('home'))
                        <li class="nav-item"><a class="nav-link nav-pill" href="{{ route('home') }}">Beranda</a></li>
                        <li class="nav-item"><a class="nav-link nav-pill {{ request()->routeIs('catalog*') ? 'active' : '' }}" href="{{ route('catalog') }}">Katalog</a></li>
                    @endunless
                </ul>

                <!-- Right Navbar Links -->
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    @auth
                        @if ($dashboardUrl && ! request()->routeIs($userRole . '.dashboard'))
                            <li class="nav-item">
                                <a class="btn btn-primary btn-pill" href="{{ $dashboardUrl }}">
                                    <i class="bi bi-grid-1x2 me-1"></i>Dashboard
                                </a>
                            </li>
                        @endif
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 text-dark" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="avatar-circle">{{ strtoupper(substr($currentUser->name, 0, 1)) }}</span>
                                <span>{{ $currentUser->name }}</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li class="px-3 py-2 border-bottom">
                                    <div class="fw-semibold small">{{ $currentUser->name }}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">{{ $currentUser->email }}</div>
                                    <span class="badge {{ $roleLabel['class'] }} mt-1">{{ $roleLabel['text'] }}</span>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2" href="{{ route('profile.edit') }}">
                                        <i class="bi bi-person-gear me-2"></i>Edit Profil
                                    </a>
                                </li>
                                @if ($userRole === 'seller')
                                    <li>
                                        <a class="dropdown-item py-2" href="{{ route('seller.profile.edit') }}">
                                            <i class="bi bi-person-badge me-2"></i>Profil & Rekening
                                        </a>
                                    </li>
                                @elseif ($userRole === 'buyer')
                                    <li>
                                        <a class="dropdown-item py-2" href="{{ route('buyer.orders.index') }}">
                                            <i class="bi bi-bag-check me-2"></i>Pesanan Saya
                                        </a>
                                    </li>
                                @endif
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger py-2">
                                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link nav-pill" href="{{ route('login') }}">Masuk</a>
                        </li>
                        @if (Route::has('register'))
                            <li class="nav-item">
                                <a class="btn btn-primary btn-pill" href="{{ route('register') }}">Daftar gratis</a>
                            </li>
                        @endif
                    @endauth
                </ul>
            </div>
        </div>
    </nav>
@endif

<!-- Main Wrapper (Sidebar + Content) -->
<div class="container-fluid flex-grow-1">
    <div class="row">
        @if ($showSidebar)
            <!-- Sidebar Desktop & Offcanvas Mobile (Berbeda per peran: buyer, seller, admin) -->
            <aside class="col-lg-3 col-xl-2 d-none d-lg-flex flex-column app-sidebar py-3 px-2">
                <a class="sidebar-brand" href="{{ url('/') }}">
                    <img src="{{ asset('images/logo.png') }}?v={{ filemtime(public_path('images/logo.png')) }}" alt="MaJa" style="height:36px;width:auto;border-radius:9px;">
                    <span class="wordmark"><span class="wm-a">Marketplace</span><span class="wm-b">Jasa</span></span>
                </a>

                <div class="flex-grow-1">
                    @include('layouts.partials.sidebar-menu', ['userRole' => $userRole])
                </div>

                @include('layouts.partials.sidebar-account', ['currentUser' => $currentUser, 'roleLabel' => $roleLabel])
            </aside>

            <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="roleSidebarOffcanvas" aria-labelledby="roleSidebarOffcanvasLabel">
                <div class="offcanvas-header border-bottom">
                    <h5 class="offcanvas-title fw-bold" id="roleSidebarOffcanvasLabel">
                        <i class="bi bi-briefcase-fill text-primary me-1"></i>Menu {{ $roleLabel['text'] }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                </div>
                <div class="offcanvas-body app-sidebar d-flex flex-column p-2">
                    <div class="flex-grow-1">
                        @include('layouts.partials.sidebar-menu', ['userRole' => $userRole])
                    </div>

                    @include('layouts.partials.sidebar-account', ['currentUser' => $currentUser, 'roleLabel' => $roleLabel])
                </div>
            </div>
        @endif

        <!-- Main Content Area -->
        @php $fullWidth = View::hasSection('full_width'); @endphp
        <main class="{{ $fullWidth ? 'col-12 p-0' : ($showSidebar ? 'col-12 col-lg-9 col-xl-10 px-3 px-md-4 py-4' : 'col-12 py-4') }}">
            <div class="{{ $fullWidth || $showSidebar ? '' : 'container' }}">
                <!-- Area Pesan Flash -->
                @php $hasFlash = session()->hasAny(['status', 'success', 'error', 'warning', 'info']); @endphp
                <div class="{{ $fullWidth && $hasFlash ? 'container pt-4' : '' }}">
                @if (session('status'))
                    <x-alert type="success" class="mb-4">
                        {{ session('status') }}
                    </x-alert>
                @endif

                @if (session('success'))
                    <x-alert type="success" class="mb-4">
                        {{ session('success') }}
                    </x-alert>
                @endif

                @if (session('error'))
                    <x-alert type="danger" class="mb-4">
                        {{ session('error') }}
                    </x-alert>
                @endif

                @if (session('warning'))
                    <x-alert type="warning" class="mb-4">
                        {{ session('warning') }}
                    </x-alert>
                @endif

                @if (session('info'))
                    <x-alert type="info" class="mb-4">
                        {{ session('info') }}
                    </x-alert>
                @endif
                </div>

                @yield('content')
            </div>
        </main>
    </div>
</div>

@unless ($showSidebar)
    @include('layouts.partials.footer')
@endunless

<!-- Pop-up konfirmasi global: dipakai form dengan atribut data-confirm -->
<div class="modal fade" id="appConfirm" tabindex="-1" aria-labelledby="appConfirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header gap-3">
                <div class="modal-head-text flex-grow-1">
                    <h5 class="modal-title" id="appConfirmTitle" data-ac-title>Konfirmasi tindakan</h5>
                    <p class="modal-sub" data-ac-message></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="pb-3"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" data-ac-ok>Ya, lanjutkan</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
    const el = document.getElementById('appConfirm');
    if (!el) return;
    const modal = new bootstrap.Modal(el);
    const q = (s) => el.querySelector(s);
    let pending = null;

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form.matches('form[data-confirm]') || form.dataset.confirmed === '1') return;
        e.preventDefault();
        pending = { form, submitter: e.submitter || null };
        q('[data-ac-title]').textContent = form.dataset.confirmTitle || 'Konfirmasi tindakan';
        q('[data-ac-message]').textContent = form.dataset.confirm;
        q('[data-ac-ok]').textContent = form.dataset.confirmOk || 'Ya, lanjutkan';
        modal.show();
    });

    q('[data-ac-ok]').addEventListener('click', () => {
        if (!pending) return;
        const { form, submitter } = pending;
        pending = null;
        form.dataset.confirmed = '1';
        modal.hide();
        form.requestSubmit ? form.requestSubmit(submitter) : form.submit();
    });
})();
</script>
@stack('scripts')
</body>
</html>
