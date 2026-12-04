@extends('layouts.app')

@php
    $isEdit = $promo->exists;
    $type   = old('discount_type', $promo->discount_type ?? 'percent');
    $date   = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->toDateString() : '';
    $number = fn ($value) => $value === null ? '' : rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
@endphp

@section('title', $isEdit ? 'Edit Kode Promo' : 'Tambah Kode Promo')

@section('content')
<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-1">
            <li class="breadcrumb-item"><a href="{{ route('admin.promos.index') }}" class="text-decoration-none">Kode Promo</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $isEdit ? 'Edit' : 'Tambah' }}</li>
        </ol>
    </nav>
    <h1 class="h4 fw-bold mb-1">{{ $isEdit ? 'Edit Kode Promo ' . $promo->code : 'Tambah Kode Promo' }}</h1>
    <p class="text-secondary small mb-0">Atur besar potongan dan tanggal berlakunya. Promo hanya bisa dipakai saat checkout dalam rentang tanggal tersebut.</p>
</div>

@if ($errors->any())
    <x-alert type="danger" title="Periksa kembali isian berikut:">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </x-alert>
@endif

<form method="POST" action="{{ $isEdit ? route('admin.promos.update', $promo) : route('admin.promos.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header fw-semibold">Informasi Promo</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label for="code" class="form-label small fw-semibold">Kode <span class="text-danger">*</span></label>
                            <input type="text" id="code" name="code" value="{{ old('code', $promo->code) }}" maxlength="30"
                                   class="form-control text-uppercase font-monospace @error('code') is-invalid @enderror" placeholder="HEMAT50" required>
                            @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Huruf, angka, - dan _ tanpa spasi.</div>
                        </div>
                        <div class="col-md-7">
                            <label for="description" class="form-label small fw-semibold">Keterangan</label>
                            <input type="text" id="description" name="description" value="{{ old('description', $promo->description) }}" maxlength="255"
                                   class="form-control @error('description') is-invalid @enderror" placeholder="Promo akhir tahun">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header fw-semibold">Besar Diskon</div>
                <div class="card-body">
                    <div class="row g-2 mb-3">
                        @foreach (['percent' => ['Persen', 'Contoh: 10% dari harga paket', 'bi-percent'], 'fixed' => ['Nominal', 'Contoh: potongan Rp100.000', 'bi-cash']] as $value => [$label, $hint, $icon])
                            <div class="col-sm-6">
                                <input type="radio" class="btn-check" name="discount_type" id="type_{{ $value }}" value="{{ $value }}" @checked($type === $value) autocomplete="off">
                                <label class="btn btn-outline-primary w-100 text-start d-flex align-items-center gap-2 py-2" for="type_{{ $value }}">
                                    <i class="bi {{ $icon }} fs-5"></i>
                                    <span class="lh-sm">
                                        <span class="d-block fw-semibold">{{ $label }}</span>
                                        <span class="d-block small opacity-75 fw-normal">{{ $hint }}</span>
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="discount_value" class="form-label small fw-semibold">Besar Diskon <span class="text-danger">*</span></label>
                            <div class="input-group has-validation">
                                <span class="input-group-text" id="prefixRp">Rp</span>
                                <input type="number" id="discount_value" name="discount_value" min="1" step="any"
                                       value="{{ old('discount_value', $number($promo->discount_value)) }}"
                                       class="form-control @error('discount_value') is-invalid @enderror" required>
                                <span class="input-group-text" id="suffixPct">%</span>
                                @error('discount_value')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-md-6" id="maxDiscountGroup">
                            <label for="max_discount" class="form-label small fw-semibold">Maksimal Potongan <span class="text-secondary fw-normal">(opsional)</span></label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">Rp</span>
                                <input type="number" id="max_discount" name="max_discount" min="1"
                                       value="{{ old('max_discount', $number($promo->max_discount)) }}"
                                       class="form-control @error('max_discount') is-invalid @enderror" placeholder="Tanpa batas">
                                @error('max_discount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header fw-semibold">Periode &amp; Kuota</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="starts_at" class="form-label small fw-semibold">Berlaku Mulai <span class="text-danger">*</span></label>
                            <input type="date" id="starts_at" name="starts_at" value="{{ old('starts_at', $date($promo->starts_at)) }}"
                                   class="form-control @error('starts_at') is-invalid @enderror" required>
                            @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="ends_at" class="form-label small fw-semibold">Berlaku Sampai <span class="text-danger">*</span></label>
                            <input type="date" id="ends_at" name="ends_at" value="{{ old('ends_at', $date($promo->ends_at)) }}"
                                   class="form-control @error('ends_at') is-invalid @enderror" required>
                            @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="usage_limit" class="form-label small fw-semibold">Kuota Pemakaian</label>
                            <input type="number" id="usage_limit" name="usage_limit" min="1"
                                   value="{{ old('usage_limit', $promo->usage_limit) }}"
                                   class="form-control @error('usage_limit') is-invalid @enderror" placeholder="Tanpa batas">
                            @error('usage_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                                       @checked(old('is_active', $promo->is_active))>
                                <label class="form-check-label small" for="is_active">Aktif (bisa dipakai pembeli selama periode berlaku)</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            @if ($isEdit)
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="small text-secondary mb-1">Status saat ini</div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge text-bg-light font-monospace fs-6">{{ $promo->code }}</span>
                            <span class="badge {{ $promo->statusLabel() === 'Berlaku' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $promo->statusLabel() }}</span>
                        </div>
                        <dl class="row small mb-0">
                            <dt class="col-6 text-secondary fw-normal">Sudah dipakai</dt>
                            <dd class="col-6 text-end">{{ $usedCount }}{{ $promo->usage_limit ? ' / ' . $promo->usage_limit : '' }} kali</dd>
                            <dt class="col-6 text-secondary fw-normal">Dibuat</dt>
                            <dd class="col-6 text-end mb-0">{{ $promo->created_at?->format('d M Y') }}</dd>
                        </dl>
                        @if ($usedCount > 0)
                            <div class="alert alert-info small py-2 px-3 mt-3 mb-0">
                                Perubahan hanya berlaku untuk pesanan berikutnya. Pesanan yang sudah memakai kode ini tetap dengan potongan lamanya.
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2 me-1"></i>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kode Promo' }}
                    </button>
                    <a href="{{ route('admin.promos.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const radios = document.querySelectorAll('input[name="discount_type"]');
    const sync = () => {
        const isPercent = document.querySelector('input[name="discount_type"]:checked')?.value === 'percent';
        document.getElementById('maxDiscountGroup').classList.toggle('d-none', !isPercent);
        document.getElementById('prefixRp').classList.toggle('d-none', isPercent);
        document.getElementById('suffixPct').classList.toggle('d-none', !isPercent);
        document.getElementById('discount_value').max = isPercent ? 100 : '';
    };
    radios.forEach((r) => r.addEventListener('change', sync));
    sync();
})();
</script>
@endpush
