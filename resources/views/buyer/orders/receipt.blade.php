@php
    $service  = $order->servicePackage->service ?? null;
    $rupiah   = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $discount = (float) $order->discount_amount;
    $methods  = [
        'bank_transfer' => 'Transfer Bank (Virtual Account)',
        'echannel'      => 'Mandiri Bill Payment',
        'qris'          => 'QRIS',
        'gopay'         => 'GoPay',
        'shopeepay'     => 'ShopeePay',
        'credit_card'   => 'Kartu Kredit',
    ];
    $method = $methods[$payment->payment_type] ?? match ($payment->payment_method) {
        'promo'      => 'Lunas dengan kode promo',
        'simulation' => 'Simulasi pembayaran',
        default      => ucwords(str_replace('_', ' ', (string) ($payment->payment_type ?: $payment->payment_method))),
    };
    $refunded = $payment->status === 'refunded';
    $receiptNo = 'KWT-' . \Illuminate\Support\Str::after($order->invoice_no, 'INV-');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kuitansi {{ $order->invoice_no }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f5f7fb; color: #1f2937; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .receipt { max-width: 760px; background: #fff; border: 1px solid #dfe5ee; border-radius: .5rem; }
        .receipt hr { border-color: #dfe5ee; opacity: 1; }
        .label { font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; }
        .brand { color: #2563eb; }
        .stamp { border: 2px solid #16a34a; color: #16a34a; border-radius: .375rem; padding: .25rem .75rem; font-weight: 700; letter-spacing: .08em; }
        .stamp.refund { border-color: #dc2626; color: #dc2626; }
        .table > :not(caption) > * > * { border-color: #dfe5ee; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .receipt { border: 0; max-width: none; margin: 0 !important; padding: 0 !important; }
        }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="no-print d-flex justify-content-between align-items-center mx-auto mb-3" style="max-width: 760px;">
        <a href="{{ route('buyer.orders.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Pesanan
        </a>
        <button type="button" class="btn btn-sm btn-primary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i>Cetak / Simpan PDF
        </button>
    </div>

    <div class="receipt mx-auto p-4 p-md-5">
        <div class="d-flex justify-content-between align-items-start gap-3">
            <div>
                <div class="h5 fw-bold mb-0 brand">Marketplace Jasa</div>
                <div class="small text-secondary">Platform jual beli jasa dengan rekening bersama (escrow)</div>
            </div>
            <div class="text-end">
                <div class="h4 fw-bold mb-0">KUITANSI</div>
                <div class="small text-secondary">{{ $receiptNo }}</div>
            </div>
        </div>

        <hr class="my-4">

        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <div class="label">Diterima dari</div>
                <div class="fw-semibold">{{ $order->buyer->name }}</div>
                <div class="small text-secondary">{{ $order->buyer->email }}</div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div class="label">Penjual</div>
                <div class="fw-semibold">{{ $seller->name ?? '-' }}</div>
                <div class="small text-secondary">{{ $seller->email ?? '' }}</div>
            </div>
            <div class="col-sm-6">
                <div class="label">No. Invoice</div>
                <div class="fw-semibold">{{ $order->invoice_no }}</div>
                <div class="small text-secondary">Dipesan {{ $order->created_at->format('d M Y, H:i') }}</div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div class="label">Tanggal Bayar</div>
                <div class="fw-semibold">{{ $payment->paid_at->format('d M Y, H:i') }}</div>
                <div class="small text-secondary">{{ $method }}</div>
            </div>
        </div>

        <table class="table align-middle mb-0">
            <thead>
                <tr class="label">
                    <th class="fw-semibold">Deskripsi</th>
                    <th class="fw-semibold text-center">Jumlah</th>
                    <th class="fw-semibold text-end">Harga</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $service->title ?? 'Jasa' }}</div>
                        <div class="small text-secondary">
                            Paket {{ $order->servicePackage->tier_name ?? '-' }}
                            &middot; {{ $order->servicePackage->delivery_days ?? '-' }} hari pengerjaan
                            &middot; {{ $order->servicePackage->revision_limit ?? 0 }}x revisi
                            @if ($service?->category) &middot; {{ $service->category->name }} @endif
                        </div>
                    </td>
                    <td class="text-center">1</td>
                    <td class="text-end text-nowrap">{{ $rupiah($order->total_price) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="row justify-content-end mt-3">
            <div class="col-sm-7 col-md-6">
                <div class="d-flex justify-content-between small py-1">
                    <span class="text-secondary">Subtotal</span>
                    <span>{{ $rupiah($order->total_price) }}</span>
                </div>
                @if ($discount > 0)
                    <div class="d-flex justify-content-between small py-1">
                        <span class="text-secondary">Diskon{{ $order->promoCode ? ' (' . $order->promoCode->code . ')' : '' }}</span>
                        <span class="text-success">- {{ $rupiah($discount) }}</span>
                    </div>
                @endif
                <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-1" style="border-color:#dfe5ee !important;">
                    <span>Total Dibayar</span>
                    <span>{{ $rupiah($payment->amount) }}</span>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-3 mt-5">
            <div class="small text-secondary" style="max-width: 420px;">
                @if ($refunded)
                    Pesanan ini dibatalkan dan dana sudah dikembalikan kepada pembeli.
                @else
                    Dana ditahan di rekening bersama platform dan baru diteruskan ke penjual setelah pesanan Anda setujui.
                @endif
                @if ($payment->transaction_id)
                    <div class="mt-1">ID Transaksi: {{ $payment->transaction_id }}</div>
                @endif
            </div>
            <div class="text-sm-end">
                <span class="stamp {{ $refunded ? 'refund' : '' }}">{{ $refunded ? 'DIKEMBALIKAN' : 'LUNAS' }}</span>
            </div>
        </div>

        <hr class="my-4">
        <p class="small text-secondary text-center mb-0">
            Kuitansi ini dibuat otomatis oleh sistem dan sah tanpa tanda tangan. Dicetak {{ now()->format('d M Y, H:i') }}.
        </p>
    </div>
</div>
</body>
</html>
