<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Services\MidtransPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    /** Biaya platform: 10% dari harga paket, dipotong dari penjual (keputusan #2). */
    private const PLATFORM_FEE_RATE = 0.10;

    public function show(ServicePackage $package)
    {
        $package->load('service.seller.sellerProfile');
        $serviceModel = $package->service;

        // Jasa yang tidak tampil di katalog (draft / penjual belum terverifikasi) tidak bisa dipesan.
        if (! $serviceModel || ! Service::visibleInCatalog()->whereKey($serviceModel->id)->exists()) {
            return redirect()
                ->route('catalog')
                ->with('error', 'Jasa ini sedang tidak tersedia untuk dipesan.');
        }

        abort_if((int) $serviceModel->seller_id === (int) auth()->id(), 403, 'Anda tidak dapat memesan jasa milik sendiri.');

        $packages = $serviceModel->packages()
            ->orderBy('price')
            ->get()
            ->mapWithKeys(fn (ServicePackage $p) => [$p->id => $this->packageToArray($p)])
            ->all();

        $selectedPackage = $packages[$package->id];

        $totalPrice  = $selectedPackage['price'];
        $platformFee = (int) round($totalPrice * self::PLATFORM_FEE_RATE);

        // Kode promo yang sudah diterapkan lewat tombol "Terapkan" (dibawa sebagai old input).
        $promo      = null;
        $discount   = 0;
        $promoInput = PromoCode::findByCode(old('promo_code'));
        if ($promoInput && $promoInput->rejectionReason(auth()->user(), $totalPrice) === null) {
            $promo    = $promoInput;
            $discount = $promo->discountFor($totalPrice);
        }
        $amountDue = $totalPrice - $discount;

        $service = [
            'id'          => $serviceModel->id,
            'title'       => $serviceModel->title,
            'category'    => $serviceModel->category?->name ?? '-',
            'seller_name' => $serviceModel->seller->name,
            'is_verified' => (bool) $serviceModel->seller->sellerProfile?->is_verified,
            'rating'      => round((float) Review::where('service_id', $serviceModel->id)->avg('rating'), 1),
            'reviews'     => Review::where('service_id', $serviceModel->id)->count(),
        ];

        return view('buyer.checkout', compact(
            'service',
            'packages',
            'selectedPackage',
            'platformFee',
            'totalPrice',
            'promo',
            'discount',
            'amountDue'
        ));
    }

    /** Tombol "Terapkan" kode promo: cek kode lalu kembali ke checkout dengan isian form tetap. */
    public function applyPromo(Request $request)
    {
        $request->validate([
            'service_package_id' => ['required', 'integer', 'exists:service_packages,id'],
            'promo_code'         => ['required', 'string', 'max:30'],
        ], [
            'promo_code.required' => 'Masukkan kode promo terlebih dahulu.',
        ]);

        $package = ServicePackage::findOrFail($request->integer('service_package_id'));
        $back    = redirect()->route('buyer.checkout', $package->id)->withInput();

        $promo = PromoCode::findByCode($request->input('promo_code'));
        if (! $promo) {
            return $back->withErrors(['promo_code' => 'Kode promo tidak ditemukan.']);
        }

        if ($reason = $promo->rejectionReason($request->user(), (float) $package->price)) {
            return $back->withErrors(['promo_code' => $reason]);
        }

        return $back->with('success', "Kode promo {$promo->code} berhasil diterapkan.");
    }

    public function store(StoreOrderRequest $request, MidtransPaymentService $payments)
    {
        $package = ServicePackage::findOrFail($request->integer('service_package_id'));

        $brief = trim($request->input('project_brief'));
        if ($request->filled('reference_link')) {
            $brief .= "\n\nReferensi: " . $request->input('reference_link');
        }

        $order = DB::transaction(function () use ($request, $package, $brief) {
            $price    = (float) $package->price;
            $promo    = null;
            $discount = 0;

            if ($request->filled('promo_code')) {
                // Kunci baris promo agar kuota tidak terlampaui saat dipakai bersamaan.
                $promo = PromoCode::where('code', strtoupper(trim($request->input('promo_code'))))
                    ->lockForUpdate()
                    ->first();

                $reason = $promo
                    ? $promo->rejectionReason($request->user(), $price)
                    : 'Kode promo tidak ditemukan.';

                if ($reason) {
                    throw ValidationException::withMessages(['promo_code' => $reason]);
                }

                $discount = $promo->discountFor($price);
            }

            return Order::create([
                'invoice_no'         => $this->generateInvoiceNo(),
                'buyer_id'           => $request->user()->id,
                'service_package_id' => $package->id,
                'status'             => 'pending_payment',
                'project_brief'      => $brief,
                'total_price'        => $price,
                'platform_fee'       => round($price * self::PLATFORM_FEE_RATE, 2),
                'deadline_at'        => null,
                'promo_code_id'      => $promo?->id,
                'discount_amount'    => $discount,
            ]);
        });

        // Promo menutup seluruh harga: tidak perlu ke Midtrans, pesanan langsung lunas.
        if ($order->amountDue() <= 0) {
            $payments->settleFree($order);

            return redirect()
                ->route('workspace.show', $order->id)
                ->with('status', "Pesanan {$order->invoice_no} dibuat dan lunas dengan kode promo. Penjual sudah bisa mulai bekerja.");
        }

        return redirect()
            ->route('buyer.orders.pay', $order->id)
            ->with('status', "Pesanan {$order->invoice_no} dibuat. Silakan selesaikan pembayaran.");
    }

    private function generateInvoiceNo(): string
    {
        $prefix = 'INV-' . now()->format('Ymd') . '-';

        $last = Order::where('invoice_no', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('invoice_no')
            ->value('invoice_no');

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function packageToArray(ServicePackage $p): array
    {
        return [
            'id'             => $p->id,
            'tier_name'      => $p->tier_name,
            'price'          => (int) round((float) $p->price),
            'delivery_days'  => (int) $p->delivery_days,
            'revision_limit' => (int) $p->revision_limit,
            'features'       => [
                "Pengerjaan {$p->delivery_days} hari kerja",
                "Maksimal {$p->revision_limit}x revisi",
            ],
        ];
    }
}