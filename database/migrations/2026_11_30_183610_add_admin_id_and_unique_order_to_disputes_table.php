<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disputes', function (Blueprint $table) {
            $table->unique('order_id');
            $table->foreignId('admin_id')->nullable()->after('raised_by')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('disputes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admin_id');
            // Foreign key order_id tetap butuh index sebelum unique dilepas
            $table->index('order_id');
            $table->dropUnique(['order_id']);
        });
    }
};