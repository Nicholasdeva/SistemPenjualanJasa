<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerReport extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_BLOCKED = 'blocked';
    public const STATUS_DISMISSED = 'dismissed';

    public const REASONS = [
        'penipuan'    => 'Penipuan atau mencurigakan',
        'tidak_kirim' => 'Tidak mengirim hasil kerja',
        'kualitas'    => 'Hasil tidak sesuai deskripsi',
        'perilaku'    => 'Perilaku tidak pantas',
        'lainnya'     => 'Lainnya',
    ];

    protected $fillable = ['reporter_id', 'seller_id', 'reason', 'description', 'status', 'admin_id', 'handled_at'];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }
}
