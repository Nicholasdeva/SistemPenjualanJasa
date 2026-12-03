<!-- Footer -->
<footer class="app-footer mt-auto py-4">
    <div class="container-fluid px-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center small text-muted gap-2">
            <div class="d-flex align-items-center gap-2">
                <img src="{{ asset('images/logo.png') }}?v={{ filemtime(public_path('images/logo.png')) }}" alt="MaJa" style="height:26px;width:auto;border-radius:7px;">
                <span><strong><span class="wordmark"><span class="wm-a">Marketplace</span><span class="wm-b">Jasa</span></span></strong> &copy; {{ date('Y') }}</span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span><i class="bi bi-shield-check text-primary me-1"></i>Transaksi aman dengan escrow</span>
            </div>
        </div>
    </div>
</footer>

