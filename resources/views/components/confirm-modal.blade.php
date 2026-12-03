@props([
    'id',
    'title' => 'Konfirmasi Tindakan',
    'message' => 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    'action' => '#',
    'method' => 'POST',
    'confirmText' => 'Ya, Lanjutkan',
    'cancelText' => 'Batal',
    'icon' => 'bi-shield-check',
    'variant' => 'primary', // dipertahankan untuk kompatibilitas; tampilan selalu biru-putih
])

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ $action }}" method="POST">
                @csrf
                @if (!in_array(strtoupper($method), ['GET', 'POST']))
                    @method($method)
                @endif

                <div class="modal-header gap-3">
                    <span class="modal-ico"><i class="bi {{ $icon }}"></i></span>
                    <div class="modal-head-text flex-grow-1">
                        <h5 class="modal-title" id="{{ $id }}Label">{{ $title }}</h5>
                        <p class="modal-sub">{{ $message }}</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                @if (trim($slot) !== '')
                    <div class="modal-body">{{ $slot }}</div>
                @else
                    <div class="pb-3"></div>
                @endif

                <div class="modal-footer">
                    <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">{{ $cancelText }}</button>
                    <button type="submit" class="btn btn-primary">{{ $confirmText }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
