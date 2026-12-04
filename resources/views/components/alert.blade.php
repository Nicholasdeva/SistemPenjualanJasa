@props([
    'type' => 'info',
    'title' => null,
    'dismissible' => true,
    'icon' => null,
    'timeout' => 5000,
])

@php
    $normalizedType = match($type) {
        'error' => 'danger',
        default => $type,
    };

    $defaultIcon = $icon ?? match($normalizedType) {
        'success' => 'bi-check-circle-fill',
        'danger'  => 'bi-exclamation-triangle-fill',
        'warning' => 'bi-exclamation-circle-fill',
        default   => 'bi-info-circle-fill',
    };

    $autoHideMs = ($dismissible && (int) $timeout > 0) ? (int) $timeout : null;
@endphp

<div {{ $attributes->merge([
    'class' => "alert alert-{$normalizedType} " . ($dismissible ? 'alert-dismissible fade show ' : '') . 'd-flex align-items-center gap-2 app-alert',
    'data-autohide' => $autoHideMs,
]) }} role="alert">
    <span class="alert-ico"><i class="bi {{ $defaultIcon }}"></i></span>
    <div class="flex-grow-1">
        @if ($title)
            <div class="fw-bold mb-1">{{ $title }}</div>
        @endif
        <div>{{ $slot }}</div>
    </div>
    @if ($dismissible)
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    @endif
</div>
