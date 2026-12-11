<?php

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\DummyDataSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests() || User::query()->exists()) {
            return;
        }

        Artisan::call('db:seed', ['--class' => DummyDataSeeder::class, '--force' => true]);
        Artisan::call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
    }

    public function down(): void
    {
        // Sengaja dikosongkan agar rollback tidak menghapus data pengguna.
    }
};
