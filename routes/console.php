<?php

use App\Models\Order;
use App\Models\WorkspaceMessage;
use App\Services\EscrowService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Pesanan berstatus delivered yang tidak direspons pembeli selama N hari dianggap disetujui:
 * dana escrow dilepas ke penjual lewat EscrowService::release (aman dipanggil ulang).
 */
Artisan::command('orders:auto-complete {--days=3}', function (EscrowService $escrow) {
    $days = max(1, (int) $this->option('days'));
    $done = 0;

    Order::where('status', 'delivered')
        ->where('updated_at', '<=', now()->subDays($days))
        ->each(function (Order $order) use ($escrow, $days, &$done) {
            try {
                DB::transaction(function () use ($order, $escrow, $days) {
                    $escrow->release($order);

                    WorkspaceMessage::create([
                        'order_id'    => $order->id,
                        'sender_id'   => $order->buyer_id,
                        'message'     => WorkspaceMessage::SYSTEM_PREFIX
                            . "Pembeli tidak merespons dalam {$days} hari. Pesanan otomatis diselesaikan dan dana diteruskan ke penjual.",
                        'is_delivery' => false,
                    ]);
                });
                $done++;
            } catch (Throwable $e) {
                report($e);
                $this->warn("Lewati {$order->invoice_no}: {$e->getMessage()}");
            }
        });

    $this->info("{$done} pesanan diselesaikan otomatis.");
})->purpose('Selesaikan otomatis pesanan delivered yang tidak direspons pembeli');

Schedule::command('orders:auto-complete')->daily();

/*
 * Samakan escrow_balance tiap penjual dengan total_price pesanan yang sedang ditahan.
 * Dipakai sekali untuk data lama yang di-seed saat escrow masih diisi nilai bersih.
 */
Artisan::command('escrow:reconcile {--dry-run}', function () {
    foreach (\App\Models\SellerProfile::with('user:id,name')->get() as $profile) {
        $held = Order::whereIn('status', EscrowService::HELD_STATUSES)
            ->whereHas('servicePackage.service', fn ($q) => $q->where('seller_id', $profile->user_id))
            ->sum('total_price');

        if (round((float) $profile->escrow_balance, 2) === round((float) $held, 2)) {
            continue;
        }

        $this->line(sprintf('%s: %s -> %s', $profile->user->name ?? $profile->user_id, $profile->escrow_balance, $held));

        if (! $this->option('dry-run')) {
            $profile->update(['escrow_balance' => $held]);
        }
    }

    $this->info($this->option('dry-run') ? 'Dry run selesai, tidak ada yang diubah.' : 'Escrow disesuaikan.');
})->purpose('Samakan saldo escrow penjual dengan pesanan yang sedang ditahan');
