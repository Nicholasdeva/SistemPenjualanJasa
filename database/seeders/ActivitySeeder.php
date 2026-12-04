<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\Review;
use App\Models\SellerProfile;
use App\Models\SellerReport;
use App\Models\Service;
use App\Models\User;
use App\Models\Withdrawal;
use App\Models\Workspace;
use App\Models\WorkspaceMessage;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Data aktivitas dalam jumlah besar (6 bulan terakhir) untuk mengisi dashboard dan daftar:
 * ±110 akun, ±80 jasa, ±450 pesanan beserta pembayaran, chat workspace, ulasan, sengketa,
 * penarikan dana, laporan penjual, dan pemakaian kode promo.
 *
 * Semua akun berdomain @demo.test, password: 123
 * Jalankan: php artisan db:seed --class=ActivitySeeder
 */
class ActivitySeeder extends Seeder
{
    private const PASSWORD = '123';
    private const DOMAIN   = 'demo.test';
    private const DAYS     = 180;

    private const BUYERS  = 80;
    private const SELLERS = 30;
    private const ORDERS  = 450;

    private int $invoiceSeq = 0;
    private string $hashedPassword;

    private const FIRST = ['Adi', 'Agus', 'Ahmad', 'Aldi', 'Alya', 'Anisa', 'Arif', 'Ayu', 'Bagas', 'Bayu', 'Bella', 'Citra', 'Dani', 'Dewi', 'Dian', 'Dimas', 'Eka', 'Fahmi', 'Fajar', 'Farah', 'Fitri', 'Gilang', 'Hana', 'Hendra', 'Indah', 'Intan', 'Irfan', 'Joko', 'Kevin', 'Laras', 'Lina', 'Lukman', 'Maya', 'Nanda', 'Nur', 'Oki', 'Putri', 'Raka', 'Rani', 'Reza', 'Rina', 'Rudi', 'Sari', 'Sinta', 'Tari', 'Teguh', 'Tika', 'Umar', 'Vina', 'Wahyu', 'Wulan', 'Yoga', 'Yusuf', 'Zahra'];
    private const LAST  = ['Pratama', 'Saputra', 'Wijaya', 'Hidayat', 'Kurniawan', 'Lestari', 'Santoso', 'Setiawan', 'Rahmawati', 'Nugroho', 'Permata', 'Siregar', 'Nasution', 'Harahap', 'Gunawan', 'Utami', 'Fauzi', 'Maulana', 'Ramadhan', 'Susanto', 'Anggraini', 'Wibowo', 'Purnama', 'Sembiring'];
    private const BANKS = ['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI', 'CIMB Niaga', 'Permata'];

    /** Template jasa per kategori: [judul, deskripsi, harga Basic]. */
    private const SERVICES = [
        'Desain' => [
            ['Desain Logo Profesional', 'Logo unik dengan 3 konsep awal, file PNG, JPG, dan file sumber vektor.', 150000],
            ['Desain Banner & Poster Promosi', 'Banner untuk media sosial, spanduk, atau poster cetak dengan ukuran sesuai kebutuhan.', 75000],
            ['Desain Kartu Nama & Kop Surat', 'Paket identitas usaha siap cetak, termasuk mockup.', 60000],
            ['Desain UI Aplikasi Mobile', 'Desain antarmuka aplikasi di Figma lengkap dengan prototipe yang bisa diklik.', 600000],
            ['Desain Feed Instagram', 'Konten feed yang konsisten dengan identitas brand, siap diunggah.', 120000],
            ['Desain Kemasan Produk', 'Label dan kemasan produk siap cetak beserta mockup 3D.', 250000],
        ],
        'Pemrograman' => [
            ['Website Toko Online Laravel', 'Toko online dengan keranjang, checkout, dan panel admin.', 2500000],
            ['Landing Page Responsif', 'Landing page cepat dan responsif, siap dipasang di hosting.', 450000],
            ['Perbaikan Bug PHP / Laravel', 'Perbaikan error, bug, dan optimasi performa website.', 100000],
            ['REST API dengan Laravel', 'Pembuatan REST API terdokumentasi untuk aplikasi mobile atau web.', 900000],
            ['Aplikasi Kasir Sederhana', 'Aplikasi kasir berbasis web untuk UMKM dengan laporan harian.', 1800000],
            ['Integrasi Payment Gateway', 'Integrasi Midtrans/Xendit ke website yang sudah ada.', 700000],
        ],
        'Penulisan' => [
            ['Artikel SEO 1000 Kata', 'Artikel original dengan riset kata kunci dan bebas plagiarisme.', 75000],
            ['Copywriting Iklan & Caption', 'Caption dan teks iklan yang persuasif untuk media sosial.', 50000],
            ['Penulisan Company Profile', 'Naskah company profile yang rapi dan profesional.', 300000],
            ['Penulisan Deskripsi Produk Marketplace', 'Deskripsi produk menarik untuk Shopee, Tokopedia, dan lainnya.', 40000],
        ],
        'Penerjemahan' => [
            ['Terjemahan Inggris - Indonesia', 'Terjemahan dokumen umum dan website dengan hasil natural.', 50000],
            ['Terjemahan Jurnal Ilmiah', 'Terjemahan abstrak dan jurnal dengan istilah akademik yang tepat.', 120000],
            ['Terjemahan Jepang - Indonesia', 'Terjemahan dokumen dan subtitle bahasa Jepang.', 90000],
        ],
        'Video' => [
            ['Edit Video YouTube', 'Editing dengan transisi, subtitle, color grading, dan musik bebas hak cipta.', 100000],
            ['Edit Video Reels & TikTok', 'Video pendek yang menarik dengan teks dan efek kekinian.', 60000],
            ['Animasi Motion Graphic', 'Video animasi explainer untuk promosi produk atau layanan.', 450000],
            ['Video Company Profile', 'Video profil perusahaan dari naskah sampai editing akhir.', 1200000],
        ],
        'Pemasaran Digital' => [
            ['Kelola Iklan Meta Ads', 'Setup dan optimasi iklan Facebook & Instagram dengan laporan mingguan.', 500000],
            ['Optimasi SEO Website', 'Audit dan optimasi SEO on-page agar website naik di Google.', 400000],
            ['Kelola Akun Instagram 1 Bulan', 'Perencanaan konten, posting rutin, dan balas komentar.', 750000],
        ],
        'Data & Analitik' => [
            ['Dashboard Excel & Google Sheets', 'Dashboard laporan otomatis dengan rumus, pivot, dan grafik.', 175000],
            ['Olah Data Statistik SPSS', 'Analisis data penelitian dengan SPSS beserta interpretasinya.', 150000],
            ['Dashboard Looker Studio', 'Visualisasi data penjualan atau iklan yang terhubung otomatis.', 350000],
        ],
        'Musik & Audio' => [
            ['Voice Over Bahasa Indonesia', 'Rekaman voice over untuk iklan dan video edukasi berkualitas studio.', 80000],
            ['Mixing & Mastering Lagu', 'Mixing dan mastering lagu agar terdengar jernih dan seimbang.', 250000],
            ['Jingle Iklan 30 Detik', 'Pembuatan jingle iklan orisinal lengkap dengan lirik.', 500000],
        ],
    ];

    private const BRIEFS = [
        'Untuk usaha kuliner rumahan, nuansa hangat dan ramah.',
        'Untuk toko online pakaian muslim, target pembeli usia 20-35 tahun.',
        'Untuk startup edukasi, kesan modern dan terpercaya.',
        'Untuk klinik kecantikan, warna lembut dan elegan.',
        'Untuk bengkel motor, kesan kuat dan sederhana.',
        'Untuk kafe kopi di Bandung, gaya minimalis.',
        'Untuk CV konstruksi, kesan profesional dan kokoh.',
        'Untuk toko oleh-oleh khas daerah, ceria dan tradisional.',
        'Untuk keperluan tugas akhir kuliah, deadline cukup ketat.',
        'Untuk komunitas olahraga lari, semangat dan energik.',
        'Untuk usaha laundry kiloan, bersih dan segar.',
        'Untuk brand skincare lokal, warna pastel.',
    ];

    private const REVIEWS = [
        5 => ['Hasilnya memuaskan, cepat dan komunikatif. Recommended!', 'Mantap, sesuai brief dan revisi cepat.', 'Profesional sekali, pasti order lagi.', 'Kerja rapi dan tepat waktu. Terima kasih kak!', 'Melebihi ekspektasi, detailnya bagus.'],
        4 => ['Bagus, hanya perlu satu kali revisi kecil.', 'Hasil oke, respon kadang agak lama.', 'Sesuai deskripsi, harga sepadan.', 'Cukup puas, komunikasi lancar.'],
        3 => ['Lumayan, tapi butuh beberapa kali revisi.', 'Hasil standar, pengiriman sedikit telat.'],
        2 => ['Kurang sesuai brief, revisinya lama.'],
        1 => ['Tidak sesuai harapan sama sekali.'],
    ];

    public function run(): void
    {
        if (User::where('email', 'pembeli001@' . self::DOMAIN)->exists()) {
            $this->command?->warn('Data aktivitas sudah ada (pembeli001@' . self::DOMAIN . '), seeder dilewati.');
            return;
        }

        mt_srand(20261204);
        $this->hashedPassword = Hash::make(self::PASSWORD);
        $this->invoiceSeq     = (int) Order::count() + 1000;

        DB::transaction(function () {
            $admin = User::where('role', 'admin')->first() ?? User::create([
                'name' => 'Admin Marketplace', 'email' => 'admin@' . self::DOMAIN,
                'password' => self::PASSWORD, 'role' => 'admin', 'email_verified_at' => now(),
            ]);

            $categories = $this->categories();
            $promos     = $this->promos($admin);
            [$sellers, $verifiedSellers] = $this->sellers($admin);
            $buyers   = $this->buyers($admin);
            $packages = $this->services($verifiedSellers, $categories);

            $balances = $this->orders($buyers, $packages, $promos, $admin);
            $this->withdrawals($verifiedSellers, $balances, $admin);
            $this->reports($buyers, $sellers, $admin);

            foreach ($verifiedSellers as $seller) {
                $seller->sellerProfile->update([
                    'wallet_balance' => max(0, round($balances[$seller->id]['wallet'] ?? 0, 2)),
                    'escrow_balance' => round($balances[$seller->id]['escrow'] ?? 0, 2),
                ]);
            }
        });

        $this->command?->info(sprintf(
            'Data aktivitas dibuat: %d pembeli, %d penjual, %d pesanan. Login: pembeli001@%s / penjual001@%s, password %s',
            self::BUYERS, self::SELLERS, self::ORDERS, self::DOMAIN, self::DOMAIN, self::PASSWORD
        ));
    }

    // ---------------------------------------------------------------- akun

    private function makeUser(string $role, int $n, Carbon $joined, ?User $admin, bool $blocked = false): User
    {
        $name   = $this->pick(self::FIRST) . ' ' . $this->pick(self::LAST);
        $prefix = $role === 'seller' ? 'penjual' : 'pembeli';

        $user = new User();
        $user->forceFill([
            'name'              => $name,
            'email'             => $prefix . str_pad((string) $n, 3, '0', STR_PAD_LEFT) . '@' . self::DOMAIN,
            'password'          => $this->hashedPassword,
            'role'              => $role,
            'email_verified_at' => $joined,
            'blocked_at'        => $blocked ? $joined->copy()->addDays(mt_rand(20, 60))->min(now()) : null,
            'blocked_reason'    => $blocked ? $this->pick(['Melanggar ketentuan layanan.', 'Terindikasi penipuan berdasarkan laporan pengguna.', 'Spam pesan ke banyak pengguna.']) : null,
            'blocked_by'        => $blocked ? $admin?->id : null,
            'created_at'        => $joined,
            'updated_at'        => $joined,
        ]);
        $user->saveQuietly();

        return $user;
    }

    private function sellers(?User $admin): array
    {
        $all = [];
        $verified = [];

        for ($n = 1; $n <= self::SELLERS; $n++) {
            $joined     = $this->pastDate(self::DAYS, 120);
            $isVerified = $n <= 24;                    // 6 penjual terakhir menunggu verifikasi
            $blocked    = in_array($n, [22, 23, 24], true);
            $user       = $this->makeUser('seller', $n, $joined, $admin, $blocked);

            $profile = new SellerProfile([
                'user_id'        => $user->id,
                'ktp_number'     => '3273' . str_pad((string) mt_rand(0, 999999999999), 12, '0', STR_PAD_LEFT),
                'bank_name'      => $this->pick(self::BANKS),
                'bank_account'   => (string) mt_rand(1000000000, 9999999999),
                'wallet_balance' => 0,
                'escrow_balance' => 0,
                'is_verified'    => $isVerified,
            ]);
            $profile->forceFill(['created_at' => $joined, 'updated_at' => $joined])->save();
            $user->setRelation('sellerProfile', $profile);

            $all[] = $user;
            if ($isVerified) {
                $verified[] = $user;
            }
        }

        return [$all, $verified];
    }

    private function buyers(?User $admin): array
    {
        $buyers = [];
        for ($n = 1; $n <= self::BUYERS; $n++) {
            $buyers[] = $this->makeUser('buyer', $n, $this->pastDate(self::DAYS, 5), $admin, in_array($n, [77, 78, 79, 80], true));
        }

        return $buyers;
    }

    // ---------------------------------------------------------------- katalog

    private function categories(): array
    {
        $cat = [];
        foreach (array_keys(self::SERVICES) as $name) {
            $cat[$name] = Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        return $cat;
    }

    /** @return array<int, \App\Models\ServicePackage> paket dari jasa yang published */
    private function services(array $sellers, array $categories): array
    {
        $packages = [];

        foreach ($sellers as $seller) {
            // Tiap penjual fokus di 1-2 kategori, 2-4 jasa.
            $cats  = (array) array_rand(self::SERVICES, mt_rand(1, 2));
            $count = mt_rand(2, 4);

            for ($i = 0; $i < $count; $i++) {
                $catName = $cats[$i % count($cats)];
                [$title, $desc, $price] = $this->pick(self::SERVICES[$catName]);
                $price   = round($price * mt_rand(80, 130) / 100, -3);
                $created = Carbon::parse($seller->created_at)->addDays(mt_rand(1, 10));
                $status  = mt_rand(1, 100) <= 90 ? 'published' : 'draft';

                $service = new Service([
                    'seller_id'   => $seller->id,
                    'category_id' => $categories[$catName]->id,
                    'title'       => $title,
                    'description' => $desc,
                    'status'      => $status,
                ]);
                $service->forceFill(['created_at' => $created, 'updated_at' => $created])->save();

                foreach ([['Basic', 1, 3, 1], ['Standard', 1.8, 5, 3], ['Premium', 3, 7, 5]] as [$tier, $mult, $days, $rev]) {
                    $package = $service->packages()->create([
                        'tier_name'      => $tier,
                        'price'          => round($price * $mult, -3),
                        'delivery_days'  => $days + mt_rand(0, 2),
                        'revision_limit' => $rev,
                    ]);
                    $package->setRelation('service', $service);
                    $service->setRelation('seller', $seller);

                    if ($status === 'published' && ! $seller->blocked_at) {
                        // Basic paling sering dipesan.
                        $weight = ['Basic' => 5, 'Standard' => 3, 'Premium' => 1][$tier];
                        for ($w = 0; $w < $weight; $w++) {
                            $packages[] = $package;
                        }
                    }
                }
            }
        }

        return $packages;
    }

    private function promos(?User $admin): array
    {
        $rows = [
            ['DEMOHEMAT10', 'Diskon 10% semua jasa', 'percent', 10, 50000, -150, 30, null],
            ['DEMOBARU25', 'Diskon 25rb untuk pengguna baru', 'fixed', 25000, null, -170, 60, 200],
            ['DEMO1212', 'Promo Harbolnas 12.12', 'percent', 20, 100000, -5, 10, 300],
            ['DEMORAMADAN', 'Promo Ramadan', 'percent', 15, 75000, -120, -90, null],
            ['DEMOUMKM50', 'Potongan 50rb khusus UMKM', 'fixed', 50000, null, -60, 30, 100],
            ['DEMOEXPIRED', 'Promo uji yang sudah nonaktif', 'fixed', 10000, null, -100, -70, 50],
        ];

        $promos = [];
        foreach ($rows as [$code, $desc, $type, $value, $max, $start, $end, $limit]) {
            $promos[] = PromoCode::firstOrCreate(['code' => $code], [
                'description'    => $desc,
                'discount_type'  => $type,
                'discount_value' => $value,
                'max_discount'   => $max,
                'starts_at'      => now()->addDays($start)->toDateString(),
                'ends_at'        => now()->addDays($end)->toDateString(),
                'usage_limit'    => $limit,
                'is_active'      => $code !== 'DEMOEXPIRED',
                'created_by'     => $admin?->id,
            ]);
        }

        return $promos;
    }

    // ---------------------------------------------------------------- transaksi

    private function orders(array $buyers, array $packages, array $promos, ?User $admin): array
    {
        $balances = [];
        $activeBuyers = array_values(array_filter($buyers, fn ($b) => ! $b->blocked_at));

        for ($n = 0; $n < self::ORDERS; $n++) {
            $buyer   = $this->pick($activeBuyers);
            $package = $this->pick($packages);
            $service = $package->service;
            $seller  = $service->seller;

            $earliest = Carbon::parse(max($buyer->created_at, $service->created_at));
            $created  = $this->dateBetween($earliest, now()->subHours(2));
            $status   = $this->statusFor($created);

            $total = (float) $package->price;
            $fee   = round($total * 0.1);
            [$promo, $discount] = $this->applyPromo($promos, $total, $created);

            $order = new Order([
                'invoice_no'         => 'INV-' . $created->format('Ymd') . '-' . str_pad((string) ++$this->invoiceSeq, 4, '0', STR_PAD_LEFT),
                'buyer_id'           => $buyer->id,
                'service_package_id' => $package->id,
                'status'             => $status,
                'revision_count'     => 0,
                'project_brief'      => $service->title . '. ' . $this->pick(self::BRIEFS),
                'total_price'        => $total,
                'platform_fee'       => $fee,
                'deadline_at'        => $created->copy()->addDays($package->delivery_days),
                'promo_code_id'      => $promo?->id,
                'discount_amount'    => $discount,
            ]);
            $order->forceFill(['created_at' => $created, 'updated_at' => $created])->save();

            $paidAt = $created->copy()->addMinutes(mt_rand(3, 180));
            $due    = max(0, $total - $discount);

            $paymentStatus = match ($status) {
                'pending_payment' => 'pending',
                'cancelled'       => mt_rand(0, 1) ? 'expired' : 'refunded', // expired = batal sebelum dibayar
                default           => 'paid',
            };
            $isPaid = in_array($paymentStatus, ['paid', 'refunded'], true);

            Payment::create([
                'order_id'          => $order->id,
                'midtrans_order_id' => $order->invoice_no . '-' . Str::upper(Str::random(4)),
                'transaction_id'    => $isPaid ? (string) Str::uuid() : null,
                'payment_method'    => 'midtrans',
                'payment_type'      => $this->pick(['bank_transfer', 'bank_transfer', 'qris', 'gopay', 'shopeepay', 'echannel']),
                'amount'            => $due,
                'status'            => $paymentStatus,
                'paid_at'           => $isPaid ? $paidAt : null,
                'created_at'        => $created,
                'updated_at'        => $paidAt,
            ]);

            if (! in_array($status, Order::WORKSPACE_STATUSES, true)) {
                continue;
            }

            Workspace::create(['order_id' => $order->id, 'created_at' => $paidAt, 'updated_at' => $paidAt]);
            $revisions = $this->chat($order, $buyer, $seller, $status, $paidAt, $package->revision_limit);
            if ($revisions) {
                $order->forceFill(['revision_count' => $revisions])->saveQuietly();
            }

            $finishedAt = $created->copy()->addDays($package->delivery_days + mt_rand(0, 3))->min(now());
            $order->forceFill(['updated_at' => $finishedAt])->saveQuietly();

            if ($status === 'completed') {
                $balances[$seller->id]['wallet'] = ($balances[$seller->id]['wallet'] ?? 0) + $total - $fee;
                if (mt_rand(1, 100) <= 85) {
                    $rating = $this->weighted([5 => 55, 4 => 30, 3 => 10, 2 => 3, 1 => 2]);
                    Review::create([
                        'order_id'   => $order->id,
                        'service_id' => $service->id,
                        'rating'     => $rating,
                        'comment'    => mt_rand(1, 10) <= 8 ? $this->pick(self::REVIEWS[$rating]) : null,
                        'created_at' => $finishedAt,
                        'updated_at' => $finishedAt,
                    ]);
                }
                // Sebagian pesanan selesai lewat sengketa yang dimenangkan penjual.
                if (mt_rand(1, 100) <= 4) {
                    $this->dispute($order, $buyer, $admin, 'resolved_seller_payout', $finishedAt);
                }
            } else {
                $balances[$seller->id]['escrow'] = ($balances[$seller->id]['escrow'] ?? 0) + $total;
            }

            if ($status === 'disputed') {
                $this->dispute($order, $buyer, null, 'open', $finishedAt);
            }
        }

        return $balances;
    }

    /** Pesanan lama hampir pasti sudah selesai/batal; pesanan baru masih berjalan. */
    private function statusFor(Carbon $created): string
    {
        $age = $created->diffInDays(now());

        if ($age > 21) {
            return $this->weighted(['completed' => 86, 'cancelled' => 9, 'disputed' => 2, 'delivered' => 1, 'in_progress' => 2]);
        }
        if ($age > 7) {
            return $this->weighted(['completed' => 55, 'delivered' => 12, 'revision' => 8, 'in_progress' => 12, 'cancelled' => 6, 'disputed' => 5, 'paid' => 2]);
        }

        return $this->weighted(['pending_payment' => 15, 'paid' => 22, 'in_progress' => 30, 'delivered' => 12, 'revision' => 6, 'completed' => 8, 'cancelled' => 7]);
    }

    private function applyPromo(array $promos, float $total, Carbon $at): array
    {
        if (mt_rand(1, 100) > 18) {
            return [null, 0];
        }

        $valid = array_values(array_filter($promos, fn (PromoCode $p) => $at->betweenIncluded($p->starts_at->copy()->startOfDay(), $p->ends_at->copy()->endOfDay())));
        if (! $valid) {
            return [null, 0];
        }

        $promo = $this->pick($valid);
        $discount = $promo->discount_type === 'percent'
            ? round($total * (float) $promo->discount_value / 100)
            : (float) $promo->discount_value;
        if ($promo->max_discount !== null) {
            $discount = min($discount, (float) $promo->max_discount);
        }

        return [$promo, min($discount, $total)];
    }

    private function dispute(Order $order, User $buyer, ?User $admin, string $status, Carbon $at): void
    {
        $reasons = [
            'Sudah lewat deadline dan penjual tidak membalas chat.',
            'Hasil yang dikirim jauh berbeda dari brief yang saya tulis.',
            'File yang dikirim tidak bisa dibuka dan penjual tidak merespon.',
            'Penjual meminta pembayaran tambahan di luar platform.',
            'Revisi sudah habis tetapi hasil masih belum sesuai paket.',
        ];

        $dispute = new Dispute([
            'order_id'       => $order->id,
            'raised_by'      => $buyer->id,
            'admin_id'       => $admin?->id,
            'reason'         => $this->pick($reasons),
            'status'         => $status,
            'admin_decision' => $status === 'resolved_seller_payout'
                ? 'Bukti chat menunjukkan pekerjaan sudah dikirim sesuai brief. Dana diteruskan ke penjual.'
                : null,
        ]);
        $dispute->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
    }

    /** Chat workspace; mengembalikan jumlah revisi yang terjadi. */
    private function chat(Order $order, User $buyer, User $seller, string $status, Carbon $start, int $revisionLimit): int
    {
        $chat = [
            [$buyer, $this->pick(['Halo kak, saya sudah bayar ya. Detailnya ada di brief.', 'Selamat siang kak, pesanan sudah saya bayar.', 'Halo, mohon dibantu ya kak. Brief sudah saya isi.']), false],
            [$seller, $this->pick(['Halo, terima kasih sudah order! Saya mulai kerjakan hari ini.', 'Siap kak, brief sudah saya baca. Ada referensi tambahan?', 'Terima kasih kak, estimasi selesai sesuai deadline ya.']), false],
        ];

        if ($status === 'paid') {
            return $this->saveChat($order, $chat, $start, 0);
        }

        $chat[] = [$buyer, $this->pick(['Siap kak, ditunggu progresnya.', 'Referensinya saya kirim nanti malam ya.', 'Oke kak, terima kasih.']), false];

        $revisions = 0;
        if (in_array($status, ['delivered', 'revision', 'completed', 'disputed'], true)) {
            $chat[] = [$seller, 'Berikut hasil pekerjaannya, silakan dicek dulu ya.', true];

            $revisions = $status === 'revision' ? 1 : (mt_rand(1, 100) <= 35 ? mt_rand(1, max(1, $revisionLimit)) : 0);
            for ($r = 0; $r < $revisions; $r++) {
                $chat[] = [$buyer, $this->pick(['Kak, tolong warnanya dibuat lebih cerah ya.', 'Bagian akhirnya bisa diperbaiki sedikit kak?', 'Ada typo di bagian kedua kak, mohon direvisi.', 'Ukurannya tolong disesuaikan lagi ya.']), false];
                if ($status !== 'revision' || $r < $revisions - 1) {
                    $chat[] = [$seller, 'Sudah saya revisi, silakan dicek kembali.', true];
                }
            }
        }

        if ($status === 'completed') {
            $chat[] = [$buyer, $this->pick(['Sudah oke kak, saya setujui. Terima kasih!', 'Mantap kak, hasilnya pas.', 'Terima kasih banyak, nanti order lagi.']), false];
        }
        if ($status === 'disputed') {
            $chat[] = [$buyer, 'Kak, hasilnya belum sesuai dan sudah lewat deadline. Saya ajukan sengketa ya.', false];
        }

        return $this->saveChat($order, $chat, $start, min($revisions, $revisionLimit));
    }

    private function saveChat(Order $order, array $chat, Carbon $start, int $revisions): int
    {
        $at = $start->copy();
        foreach ($chat as [$sender, $text, $isDelivery]) {
            $at = $at->copy()->addMinutes(mt_rand(15, 900))->min(now());
            $msg = new WorkspaceMessage([
                'order_id'       => $order->id,
                'sender_id'      => $sender->id,
                'message'        => $text,
                'attachment_url' => $isDelivery ? 'deliveries/' . $order->invoice_no . '.zip' : null,
                'is_delivery'    => $isDelivery,
            ]);
            $msg->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
        }

        return $revisions;
    }

    private function withdrawals(array $sellers, array &$balances, ?User $admin): void
    {
        foreach ($sellers as $seller) {
            $profile = $seller->sellerProfile;
            $count   = mt_rand(0, 4);

            for ($i = 0; $i < $count; $i++) {
                $available = $balances[$seller->id]['wallet'] ?? 0;
                if ($available < 100000) {
                    break;
                }

                $amount = round($available * mt_rand(20, 60) / 100, -4);
                $status = $i === $count - 1 && mt_rand(0, 1)
                    ? 'pending'
                    : $this->weighted(['approved' => 80, 'rejected' => 20]);
                $at = $this->pastDate($status === 'pending' ? 5 : 150, 0);

                $w = new Withdrawal([
                    'seller_id'    => $seller->id,
                    'amount'       => $amount,
                    'bank_account' => $profile->bank_name . ' - ' . $profile->bank_account,
                    'status'       => $status,
                    'admin_id'     => $status === 'pending' ? null : $admin?->id,
                ]);
                $w->forceFill(['created_at' => $at, 'updated_at' => $at])->save();

                // Saldo dipotong saat pengajuan; dikembalikan bila ditolak.
                if ($status !== 'rejected') {
                    $balances[$seller->id]['wallet'] = $available - $amount;
                }
            }
        }
    }

    private function reports(array $buyers, array $sellers, ?User $admin): void
    {
        $texts = [
            'penipuan'    => 'Penjual meminta transfer langsung ke rekening pribadi di luar aplikasi.',
            'tidak_kirim' => 'Sudah seminggu lewat deadline, hasil tidak dikirim sama sekali.',
            'kualitas'    => 'Hasil kerja sangat jauh dari contoh portofolio yang ditampilkan.',
            'perilaku'    => 'Penjual membalas dengan kata-kata kasar saat diminta revisi.',
            'lainnya'     => 'Jasa yang ditawarkan sepertinya menyalin karya orang lain.',
        ];

        for ($i = 0; $i < 30; $i++) {
            $seller = $this->pick($sellers);
            $reason = array_rand($texts);
            $status = $seller->blocked_at ? 'blocked' : $this->weighted(['open' => 45, 'dismissed' => 55]);
            $at     = $this->pastDate(120, 0);

            $report = new SellerReport([
                'reporter_id' => $this->pick($buyers)->id,
                'seller_id'   => $seller->id,
                'reason'      => $reason,
                'description' => $texts[$reason],
                'status'      => $status,
                'admin_id'    => $status === 'open' ? null : $admin?->id,
                'handled_at'  => $status === 'open' ? null : $at->copy()->addDays(mt_rand(0, 3))->min(now()),
            ]);
            $report->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
        }
    }

    // ---------------------------------------------------------------- util

    private function pick(array $items): mixed
    {
        return $items[array_rand($items)];
    }

    private function weighted(array $weights): string|int
    {
        $roll = mt_rand(1, array_sum($weights));
        foreach ($weights as $key => $w) {
            if (($roll -= $w) <= 0) {
                return $key;
            }
        }

        return array_key_first($weights);
    }

    private function pastDate(int $maxDays, int $minDays): Carbon
    {
        return now()->subDays(mt_rand($minDays, $maxDays))->setTime(mt_rand(7, 22), mt_rand(0, 59), mt_rand(0, 59));
    }

    private function dateBetween(Carbon $from, Carbon $to): Carbon
    {
        if ($from->gte($to)) {
            return $to->copy();
        }

        // Condong ke tanggal terbaru agar grafik tampak tumbuh.
        $ratio = sqrt(mt_rand(0, 1000000) / 1000000);

        return Carbon::createFromTimestamp($from->timestamp + (int) (($to->timestamp - $from->timestamp) * $ratio));
    }
}
