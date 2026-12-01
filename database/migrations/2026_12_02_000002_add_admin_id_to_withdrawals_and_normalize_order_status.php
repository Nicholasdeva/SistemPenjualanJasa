<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Admin yang memproses penarikan (blueprint Tahap 3).
        Schema::table('withdrawals', function (Blueprint $table) {
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
        });

        // Keputusan Tahap 2 no. 1: status menunggu bayar memakai pending_payment.
        DB::table('orders')->where('status', 'pending')->update(['status' => 'pending_payment']);
    }

    public function down(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admin_id');
        });
    }
};
