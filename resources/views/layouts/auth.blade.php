<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}?v={{ filemtime(public_path('images/favicon.png')) }}">
    <title>@yield('title') · MarketplaceJasa</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}" rel="stylesheet">

    <style>
        .auth-split { min-height: 100vh; }
        .auth-hero {
            position: relative; overflow: hidden; color: #fff;
            background: #0f172a url('{{ asset('images/auth-bg.jpg') }}') 38% center / cover no-repeat;
        }
        .auth-hero::before {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(180deg, rgba(15,23,42,.6) 0%, rgba(15,23,42,.1) 25%, rgba(15,23,42,.55) 55%, rgba(15,23,42,.92) 100%);
        }
        .auth-hero-inner { position: relative; z-index: 1; height: 100%; min-height: 0; padding: 2rem 3rem; display: flex; flex-direction: column; justify-content: space-between; }
        .auth-back {
            display: inline-flex; align-self: flex-start; align-items: center; gap: .45rem;
            text-decoration: none; font-size: .88rem; font-weight: 600; color: #fff;
            background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.3);
            padding: .45rem 1rem; border-radius: 999px; backdrop-filter: blur(6px);
            transition: background-color .15s, border-color .15s, transform .15s;
        }
        .auth-back:hover { background: rgba(255,255,255,.26); border-color: rgba(255,255,255,.45); color: #fff; transform: translateX(-2px); }
        .auth-back-dark {
            display: inline-flex; align-items: center; gap: .45rem;
            font-size: .9rem; font-weight: 600; color: #334155; text-decoration: none;
            padding: .45rem .9rem; border: 1px solid #d5dbe5; border-radius: 999px; background: #fff;
            transition: border-color .15s, color .15s, transform .15s;
        }
        .auth-back-dark:hover { border-color: #0f172a; color: #0f172a; transform: translateX(-2px); }
        .auth-hero h2 { color: #fff !important; text-shadow: 0 2px 14px rgba(0,0,0,.35); font-size: clamp(1.7rem, 2.8vw, 2.5rem); font-weight: 700; line-height: 1.15; letter-spacing: -.02em; }
        .auth-points { list-style: none; padding: 0; margin: 1.25rem 0 0; display: flex; flex-wrap: wrap; gap: .5rem .6rem; }
        .auth-points li {
            display: inline-flex; align-items: center; gap: .4rem; padding: .4rem .9rem; font-size: .85rem; font-weight: 600;
            background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.3); border-radius: 999px; backdrop-filter: blur(6px);
        }
        .auth-panel { background: #fff; }
        .auth-form { width: 100%; max-width: 400px; color: #0b0f19; }
        .auth-head { margin-bottom: 2rem; }
        .auth-head h1 { font-size: 1.85rem; font-weight: 700; letter-spacing: -.025em; margin: 0 0 .4rem; color: #0b0f19; }
        .auth-head p { color: #64748b; margin: 0; }

        .auth-form .field { margin-bottom: 1.15rem; }
        .auth-form .field > label, .auth-form .field label[for] { display: inline-block; font-size: .875rem; font-weight: 500; color: #1e293b; margin-bottom: .45rem; }
        .auth-form .form-control {
            height: 48px; padding: 0 .95rem; font-size: .95rem;
            border: 1px solid #d5dbe5; border-radius: 10px; background: #fff;
            transition: border-color .15s, box-shadow .15s;
        }
        .auth-form .form-control::placeholder { color: #a0aabb; }
        .auth-form .form-control:hover { border-color: #b9c3d3; }
        .auth-form .form-control:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, .14); }
        .auth-form .form-control.is-invalid { border-color: #dc2626; background-image: none; padding-right: .95rem; }
        .auth-form .form-control.is-invalid:focus { box-shadow: 0 0 0 3px rgba(220, 38, 38, .12); }
        .auth-form .invalid-feedback { font-size: .82rem; margin-top: .35rem; }

        .pw-wrap { position: relative; }
        .pw-wrap .form-control { padding-right: 2.9rem; }
        .pw-toggle {
            position: absolute; top: 50%; right: .4rem; transform: translateY(-50%);
            width: 36px; height: 36px; border: 0; background: transparent; border-radius: 8px;
            color: #94a3b8; display: inline-flex; align-items: center; justify-content: center;
        }
        .pw-toggle:hover { color: #334155; background: #f1f5f9; }

        .link-sub { font-size: .84rem; color: #2563eb; text-decoration: none; font-weight: 500; }
        .link-sub:hover { text-decoration: underline; }

        .auth-form .form-check-label { font-size: .9rem; color: #475569; }
        .auth-form .form-check-input { width: 1.05em; height: 1.05em; margin-top: .22em; border-color: #c3ccd9; }

        .btn-submit { height: 48px; border-radius: 10px; font-weight: 600; font-size: .98rem; }

        .role-pick { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem; }
        .role-pick input { position: absolute; opacity: 0; pointer-events: none; }
        .role-pick label {
            display: block; margin: 0 !important; cursor: pointer;
            padding: .8rem .95rem; border: 1px solid #d5dbe5; border-radius: 10px; background: #fff;
            transition: border-color .15s, background-color .15s, box-shadow .15s;
        }
        .role-pick label:hover { border-color: #b9c3d3; }
        .role-pick .t { display: block; font-weight: 600; color: #0b0f19; font-size: .92rem; }
        .role-pick .d { display: block; font-size: .78rem; color: #64748b; margin-top: .1rem; font-weight: 400; }
        .role-pick input:checked + label { border-color: #2563eb; background: #f5f8ff; box-shadow: 0 0 0 1px #2563eb inset; }
        .role-pick input:focus-visible + label { box-shadow: 0 0 0 3px rgba(37, 99, 235, .2); }

        .auth-switch { text-align: center; font-size: .9rem; color: #64748b; margin: 1.75rem 0 0; }
        .auth-switch a { color: #2563eb; font-weight: 600; text-decoration: none; }
        .auth-switch a:hover { text-decoration: underline; }
        @media (min-width: 992px) {
            html, body { height: 100%; }
            .auth-split, .auth-panel { min-height: 100vh; }
            .auth-hero { position: sticky; top: 0; height: 100vh; align-self: flex-start; }
        }
    </style>
</head>
<body>
<div class="container-fluid p-0">
    <div class="row g-0 auth-split">

        <div class="col-lg-6 d-none d-lg-block auth-hero">
            <div class="auth-hero-inner">
                <a href="{{ route('home') }}" class="auth-back">
                    <i class="bi bi-arrow-left"></i><span>Kembali</span>
                </a>

                <div>
                    <h2 class="mb-2">Kerjakan proyekmu bareng freelancer terverifikasi</h2>
                    <p class="mb-0" style="color:#e2e8f0; max-width: 480px;">
                        Harga paket jelas, dana ditahan di escrow dan baru diteruskan setelah hasilnya kamu setujui.
                    </p>
                    <ul class="auth-points">
                        <li><i class="bi bi-shield-check"></i> Escrow aman</li>
                        <li><i class="bi bi-patch-check"></i> Penjual terverifikasi</li>
                        <li><i class="bi bi-chat-dots"></i> Workspace pesanan</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6 auth-panel d-flex flex-column align-items-center justify-content-center p-4 p-md-5">
            <div class="w-100 d-lg-none mb-4" style="max-width: 400px;">
                <a href="{{ route('home') }}" class="auth-back-dark">
                    <i class="bi bi-arrow-left"></i><span>Kembali</span>
                </a>
            </div>

            <div class="auth-form">
                @foreach (['status' => 'success', 'success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'] as $key => $type)
                    @if (session($key))
                        <x-alert :type="$type" class="mb-4">{{ session($key) }}</x-alert>
                    @endif
                @endforeach

                @yield('content')
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.pw-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var input = document.getElementById(btn.dataset.target);
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
});

document.querySelectorAll('.alert[data-autohide]').forEach((el) => {
    const ms = parseInt(el.dataset.autohide, 10);
    if (!ms || ms <= 0) return;

    setTimeout(() => {
        bootstrap.Alert.getOrCreateInstance(el).close();
    }, ms);
});
</script>
@stack('styles')
@stack('scripts')
</body>
</html>
