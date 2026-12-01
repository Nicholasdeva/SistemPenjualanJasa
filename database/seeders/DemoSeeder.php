<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Review;
use App\Models\SellerProfile;
use App\Models\SellerReport;
use App\Models\Service;
use App\Models\User;
use App\Models\Withdrawal;
use App\Models\Workspace;
use App\Models\WorkspaceMessage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Akun demo siap tes + data tambahan untuk katalog. Password semua akun: 123
 *   admin@gmail.com   (admin)
 *   penjual@gmail.com (penjual terverifikasi, punya jasa, pesanan di semua status, saldo)
 *   pembeli@gmail.com (pembeli, punya pesanan di semua status)
 *
 * Jalankan: php artisan db:seed --class=DemoSeeder   (aman diulang)
 */
class DemoSeeder extends Seeder
{
    private const PASSWORD = '123';

    private int $invoiceSeq = 500;

    public function run(): void
    {
        DB::transaction(function () {
            $admin = User::updateOrCreate(
                ['email' => 'admin@gmail.com'],
                ['name' => 'Admin Marketplace', 'password' => self::PASSWORD, 'role' => 'admin', 'email_verified_at' => now()]
            );

            // Data lokal lama: akun "penjual@gmail.com" pernah dibuat sebagai pembeli.
            // Jadikan akun itu pembeli@gmail.com (pesanannya ikut), lalu buat penjual@gmail.com yang baru.
            $old = User::where('email', 'penjual@gmail.com')->where('role', 'buyer')->first();
            if ($old && ! User::where('email', 'pembeli@gmail.com')->exists()) {
                $old->update(['email' => 'pembeli@gmail.com', 'name' => 'Pembeli Demo']);
            }

            $buyer = User::updateOrCreate(
                ['email' => 'pembeli@gmail.com'],
                ['name' => 'Pembeli Demo', 'password' => self::PASSWORD, 'role' => 'buyer', 'email_verified_at' => now()]
            );

            $seller = User::updateOrCreate(
                ['email' => 'penjual@gmail.com'],
                ['name' => 'Penjual Demo', 'password' => self::PASSWORD, 'role' => 'seller', 'email_verified_at' => now(),
                 'blocked_at' => null, 'blocked_reason' => null, 'blocked_by' => null]
            );
            SellerProfile::updateOrCreate(
                ['user_id' => $seller->id],
                ['ktp_number' => '3273011203990004', 'bank_name' => 'BCA', 'bank_account' => '7310256489', 'is_verified' => true]
            );

            if ($seller->services()->exists()) {
                $this->command?->warn('Data demo sudah ada. Akun dan password sudah dipastikan, data tidak dibuat ulang.');
                return;
            }

            $cat = [];
            foreach (['Desain', 'Pemrograman', 'Penulisan', 'Penerjemahan', 'Video', 'Pemasaran Digital', 'Data & Analitik', 'Musik & Audio'] as $name) {
                $cat[$name] = Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
            }

            // ---------- Jasa milik penjual demo ----------
            $mine = [
                ['Desain', 'Desain UI/UX Aplikasi Mobile', 'Desain antarmuka aplikasi Android/iOS di Figma: wireframe, desain final, dan prototype yang bisa diklik.', 300000, 'published'],
                ['Pemrograman', 'Landing Page Responsif HTML & Bootstrap', 'Landing page cepat dan responsif dengan HTML, CSS, dan Bootstrap 5. Siap dipasang di hosting mana pun.', 400000, 'published'],
                ['Penulisan', 'Penulisan Caption Instagram 30 Hari', 'Caption Instagram untuk 30 hari lengkap dengan hashtag dan ajakan bertindak yang sesuai brand.', 90000, 'published'],
                ['Desain', 'Desain Banner & Poster Promosi', 'Banner dan poster promosi untuk media sosial, marketplace, atau cetak. Termasuk file siap cetak.', 60000, 'published'],
                ['Video', 'Logo Animasi Intro 5 Detik', 'Animasi logo singkat untuk intro video YouTube atau presentasi.', 150000, 'draft'],
            ];
            $pkg = [];
            foreach ($mine as [$category, $title, $desc, $price, $status]) {
                $pkg[$title] = $this->service($seller, $cat[$category], $title, $desc, $price, $status);
            }

            // ---------- Jasa tambahan dari penjual dummy lain (memperkaya katalog) ----------
            $extra = [
                ['dewi.writer@gmail.com', 'Penulisan', 'Proofreading Skripsi & Jurnal', 'Cek ejaan, tata bahasa, dan konsistensi istilah sesuai PUEBI untuk skripsi atau jurnal.', 100000],
                ['andi.dev@gmail.com', 'Pemrograman', 'Pembuatan Bot Telegram atau WhatsApp', 'Bot otomatis untuk balas pesan, cek pesanan, atau notifikasi, lengkap dengan panduan pemakaian.', 350000],
                ['andi.dev@gmail.com', 'Data & Analitik', 'Scraping & Olah Data dengan Python', 'Ambil data dari website lalu rapikan menjadi Excel atau CSV yang siap dianalisis.', 250000],
                ['nadia.video@gmail.com', 'Musik & Audio', 'Jingle Iklan 15 Detik', 'Jingle orisinal untuk iklan radio, video, atau media sosial.', 300000],
                ['nadia.video@gmail.com', 'Video', 'Subtitle & Transkrip Video', 'Transkrip dan subtitle Bahasa Indonesia atau Inggris dengan timing yang rapi.', 40000],
                ['rizky.design@gmail.com', 'Desain', 'Desain Kartu Nama & Kop Surat', 'Kartu nama dan kop surat profesional yang serasi dengan logo usaha.', 50000],
            ];
            foreach ($extra as [$email, $category, $title, $desc, $price]) {
                $owner = User::where('email', $email)->first();
                if ($owner && ! Service::where('title', $title)->exists()) {
                    $this->service($owner, $cat[$category], $title, $desc, $price, 'published');
                }
            }

            // ---------- Pesanan ----------
            $others = User::whereIn('email', ['budi.santoso@gmail.com', 'siti.rahma@gmail.com', 'agus.wijaya@gmail.com'])->get()->keyBy('email');
            $rizkyLogo = $this->packagesOf('Desain Logo Minimalis untuk UMKM');
            $dewiSeo = $this->packagesOf('Penulisan Artikel SEO 1000 Kata');

            // [pembeli, paket, status, hari lalu, brief, rating|null, komentar]
            $orders = [
                [$buyer, $pkg['Desain UI/UX Aplikasi Mobile']['Standard'], 'in_progress', 2, 'Desain aplikasi pemesanan katering: login, menu, keranjang, dan riwayat pesanan.', null, null],
                [$buyer, $pkg['Landing Page Responsif HTML & Bootstrap']['Basic'], 'delivered', 4, 'Landing page untuk kursus bahasa Inggris online, warna biru dan putih.', null, null],
                [$buyer, $pkg['Penulisan Caption Instagram 30 Hari']['Premium'], 'revision', 5, 'Caption untuk toko kue rumahan, gaya santai dan hangat.', null, null],
                [$buyer, $pkg['Desain Banner & Poster Promosi']['Basic'], 'paid', 1, 'Poster promo diskon 50% akhir tahun untuk toko sepatu.', null, null],
                [$buyer, $pkg['Desain UI/UX Aplikasi Mobile']['Basic'], 'completed', 20, 'Redesain halaman profil aplikasi gym.', 5, 'Desainnya rapi dan prototype-nya memudahkan tim developer kami.'],
                [$buyer, $pkg['Desain Banner & Poster Promosi']['Standard'], 'completed', 14, 'Banner marketplace untuk 5 produk unggulan.', null, null],
                [$buyer, $pkg['Landing Page Responsif HTML & Bootstrap']['Standard'], 'pending_payment', 1, 'Landing page untuk acara webinar kesehatan.', null, null],
            ];
            if ($others->has('budi.santoso@gmail.com')) {
                $orders[] = [$others['budi.santoso@gmail.com'], $pkg['Penulisan Caption Instagram 30 Hari']['Basic'], 'completed', 25, 'Caption untuk akun travel lokal.', 4, 'Captionnya kreatif, cuma perlu sedikit penyesuaian gaya bahasa.'];
            }
            if ($others->has('siti.rahma@gmail.com')) {
                $orders[] = [$others['siti.rahma@gmail.com'], $pkg['Desain Banner & Poster Promosi']['Premium'], 'completed', 18, 'Paket poster untuk pembukaan cabang baru.', 5, 'Cepat, hasil cetaknya tajam. Pasti order lagi.'];
            }
            if ($others->has('agus.wijaya@gmail.com')) {
                $orders[] = [$others['agus.wijaya@gmail.com'], $pkg['Landing Page Responsif HTML & Bootstrap']['Premium'], 'disputed', 9, 'Landing page toko furnitur dengan galeri produk.', null, null];
            }
            if ($rizkyLogo) {
                $orders[] = [$buyer, $rizkyLogo['Basic'], 'delivered', 3, 'Logo untuk usaha jasa servis AC "Dingin Jaya".', null, null];
            }
            if ($dewiSeo) {
                $orders[] = [$buyer, $dewiSeo['Basic'], 'completed', 11, 'Artikel tentang tips memilih laptop untuk mahasiswa.', 4, 'Artikelnya informatif dan mudah dibaca.'];
            }

            foreach ($orders as [$orderBuyer, $package, $status, $daysAgo, $brief, $rating, $comment]) {
                $this->order($orderBuyer, $package, $status, $daysAgo, $brief, $rating, $comment);
            }

            // ---------- Penarikan saldo penjual demo ----------
            $profile = $seller->sellerProfile()->first();
            foreach ([[100000, 'approved', 10], [50000, 'pending', 1]] as [$amount, $status, $daysAgo]) {
                $w = Withdrawal::create([
                    'seller_id'    => $seller->id,
                    'amount'       => $amount,
                    'bank_account' => 'BCA - 7310256489',
                    'status'       => $status,
                    'admin_id'     => $status === 'approved' ? $admin->id : null,
                ]);
                $w->forceFill(['created_at' => now()->subDays($daysAgo), 'updated_at' => now()->subDays(max(0, $daysAgo - 1))])->saveQuietly();
                $profile->decrement('wallet_balance', $amount);
            }

            // ---------- Laporan penjual untuk dicoba admin ----------
            $fajar = User::where('email', 'fajar.marketing@gmail.com')->first();
            if ($fajar) {
                SellerReport::firstOrCreate(
                    ['reporter_id' => $buyer->id, 'seller_id' => $fajar->id, 'status' => SellerReport::STATUS_OPEN],
                    ['reason' => 'tidak_kirim', 'description' => 'Sudah chat berkali-kali soal iklan yang saya pesan tapi tidak ada balasan sama sekali.']
                );
            }
        });

        $this->command?->info('Akun demo siap: admin@gmail.com, penjual@gmail.com, pembeli@gmail.com (password: ' . self::PASSWORD . ')');
    }

    /** @return array{Basic: \App\Models\ServicePackage, Standard: \App\Models\ServicePackage, Premium: \App\Models\ServicePackage} */
    private function service(User $owner, Category $category, string $title, string $desc, int $price, string $status): array
    {
        $service = Service::create([
            'seller_id'   => $owner->id,
            'category_id' => $category->id,
            'title'       => $title,
            'description' => $desc,
            'status'      => $status,
        ]);

        return [
            'Basic'    => $service->packages()->create(['tier_name' => 'Basic', 'price' => $price, 'delivery_days' => 3, 'revision_limit' => 1]),
            'Standard' => $service->packages()->create(['tier_name' => 'Standard', 'price' => round($price * 1.8, -3), 'delivery_days' => 5, 'revision_limit' => 3]),
            'Premium'  => $service->packages()->create(['tier_name' => 'Premium', 'price' => round($price * 3, -3), 'delivery_days' => 7, 'revision_limit' => 5]),
        ];
    }

    private function packagesOf(string $title): ?array
    {
        $service = Service::where('title', $title)->with('packages')->first();

        return $service ? $service->packages->keyBy('tier_name')->all() : null;
    }

    private function order(User $buyer, $package, string $status, int $daysAgo, string $brief, ?int $rating, ?string $comment): void
    {
        $seller  = $package->service->seller;
        $profile = $seller->sellerProfile()->first();
        $created = now()->subDays($daysAgo)->subHours(rand(1, 8));
        $total   = (float) $package->price;
        $fee     = round($total * 0.1);
        $paidAt  = $created->copy()->addMinutes(15);

        $order = Order::create([
            'invoice_no'         => 'INV-' . $created->format('Ymd') . '-' . str_pad((string) ++$this->invoiceSeq, 4, '0', STR_PAD_LEFT),
            'buyer_id'           => $buyer->id,
            'service_package_id' => $package->id,
            'status'             => $status,
            'revision_count'     => $status === 'revision' ? 1 : 0,
            'project_brief'      => $brief,
            'total_price'        => $total,
            'platform_fee'       => $fee,
            'deadline_at'        => $status === 'pending_payment' ? null : $paidAt->copy()->addDays($package->delivery_days),
        ]);
        $order->forceFill(['created_at' => $created, 'updated_at' => $created])->saveQuietly();

        if ($status === 'pending_payment') {
            return; // pembeli bisa mencoba bayar lewat Midtrans atau simulasi
        }

        Payment::create([
            'order_id'       => $order->id,
            'payment_method' => 'virtual_account',
            'amount'         => $total,
            'status'         => 'paid',
            'paid_at'        => $paidAt,
        ]);
        Workspace::firstOrCreate(['order_id' => $order->id]);
        $this->chat($order, $buyer, $seller, $status, $created);

        if ($status === 'completed') {
            $profile->increment('wallet_balance', $total - $fee);
            if ($rating) {
                Review::create([
                    'order_id'   => $order->id,
                    'service_id' => $package->service_id,
                    'rating'     => $rating,
                    'comment'    => $comment,
                    'created_at' => $created->copy()->addDays($package->delivery_days + 1),
                ]);
            }
        } else {
            // Escrow menahan total_price penuh, sama seperti EscrowService::hold.
            $profile->increment('escrow_balance', $total);
        }

        if ($status === 'disputed') {
            Dispute::create([
                'order_id'  => $order->id,
                'raised_by' => $buyer->id,
                'reason'    => 'Galeri produk tidak berfungsi di HP dan penjual belum memperbaiki setelah dua kali diminta.',
                'status'    => 'open',
            ]);
        }
    }

    private function chat(Order $order, User $buyer, User $seller, string $status, $start): void
    {
        $lines = [
            [$buyer, 'Halo kak, pesanan sudah saya bayar. Detail brief ada di atas ya.', false],
            [$seller, 'Halo, terima kasih! Brief sudah saya baca, segera saya kerjakan.', false],
        ];
        if (in_array($status, ['delivered', 'revision', 'completed', 'disputed'], true)) {
            $lines[] = [$seller, 'Hasil pekerjaan sudah saya kirim, silakan dicek.', true];
        }
        if ($status === 'revision') {
            $lines[] = [$buyer, 'Kak, beberapa caption tolong dibuat lebih singkat ya.', false];
            $lines[] = [WorkspaceMessage::SYSTEM_PREFIX . 'Pembeli mengajukan Permintaan Revisi #1.', null, false];
        }
        if ($status === 'completed') {
            $lines[] = [$buyer, 'Sudah sesuai, saya setujui. Terima kasih kak!', false];
        }
        if ($status === 'disputed') {
            $lines[] = [$buyer, 'Galerinya masih error di HP, saya ajukan sengketa ya.', false];
        }

        foreach ($lines as $i => $line) {
            [$who, $text, $isDelivery] = is_string($line[0]) ? [$buyer, $line[0], false] : $line;
            $file = null;
            if ($isDelivery) {
                // File contoh agar tombol unduh di workspace benar-benar berfungsi.
                $file = 'deliveries/hasil-' . $order->invoice_no . '.txt';
                Storage::disk('public')->put($file, "Contoh file hasil kerja untuk pesanan {$order->invoice_no}.
Dibuat oleh DemoSeeder.");
            }
            $msg = WorkspaceMessage::create([
                'order_id'       => $order->id,
                'sender_id'      => $who->id,
                'message'        => $text,
                'attachment_url' => $file,
                'is_delivery'    => (bool) $isDelivery,
            ]);
            $at = $start->copy()->addHours(1 + $i * 5);
            $msg->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
        }
    }
}
