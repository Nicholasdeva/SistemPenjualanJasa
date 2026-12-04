<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoCode extends Model
{
    public const TYPE_PERCENT = 'percent';
    public const TYPE_FIXED   = 'fixed';

    /** Tanggal berlaku promo dihitung dengan jam Indonesia (aplikasi berjalan di UTC). */
    public const TIMEZONE = 'Asia/Jakarta';

    protected $fillable = [
        'code',
        'description',
        'discount_type',
        'discount_value',
        'max_discount',
        'starts_at',
        'ends_at',
        'usage_limit',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'max_discount'   => 'decimal:2',
            'starts_at'      => 'date',
            'ends_at'        => 'date',
            'usage_limit'    => 'integer',
            'is_active'      => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public static function findByCode(?string $code): ?self
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : static::where('code', $code)->first();
    }

    /** Pesanan yang menghitung kuota: semua pesanan kecuali yang dibatalkan. */
    public function usedCount(): int
    {
        return $this->orders()->where('status', '!=', 'cancelled')->count();
    }

    public function isRunningToday(): bool
    {
        $today = now(self::TIMEZONE)->toDateString();

        return $this->starts_at->toDateString() <= $today && $this->ends_at->toDateString() >= $today;
    }

    /** Status untuk tampilan admin. */
    public function statusLabel(): string
    {
        $today = now(self::TIMEZONE)->toDateString();

        return match (true) {
            ! $this->is_active                                => 'Nonaktif',
            $this->starts_at->toDateString() > $today         => 'Terjadwal',
            $this->ends_at->toDateString() < $today           => 'Kedaluwarsa',
            $this->usage_limit !== null && $this->usedCount() >= $this->usage_limit => 'Kuota habis',
            default                                           => 'Berlaku',
        };
    }

    /** Besar potongan (rupiah bulat) untuk harga tertentu, tidak melebihi harga. */
    public function discountFor(float $price): int
    {
        $discount = $this->discount_type === self::TYPE_PERCENT
            ? $price * ((float) $this->discount_value / 100)
            : (float) $this->discount_value;

        if ($this->discount_type === self::TYPE_PERCENT && $this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return (int) min(round($discount), round($price));
    }

    /** Pesan error bila promo tidak bisa dipakai pembeli ini untuk harga ini; null bila bisa. */
    public function rejectionReason(User $buyer, float $price): ?string
    {
        if (! $this->is_active) {
            return 'Kode promo ini sedang tidak aktif.';
        }

        if (! $this->isRunningToday()) {
            return 'Kode promo hanya berlaku ' . $this->periodLabel() . '.';
        }

        if ($this->usage_limit !== null && $this->usedCount() >= $this->usage_limit) {
            return 'Kuota kode promo ini sudah habis.';
        }

        $alreadyUsed = $this->orders()
            ->where('buyer_id', $buyer->id)
            ->where('status', '!=', 'cancelled')
            ->exists();
        if ($alreadyUsed) {
            return 'Anda sudah pernah memakai kode promo ini.';
        }

        return null;
    }

    public function discountLabel(): string
    {
        if ($this->discount_type === self::TYPE_PERCENT) {
            $label = rtrim(rtrim(number_format((float) $this->discount_value, 2, ',', '.'), '0'), ',') . '%';

            return $this->max_discount !== null
                ? $label . ' (maks. Rp ' . number_format((float) $this->max_discount, 0, ',', '.') . ')'
                : $label;
        }

        return 'Rp ' . number_format((float) $this->discount_value, 0, ',', '.');
    }

    public function periodLabel(): string
    {
        $start = $this->starts_at->translatedFormat('d M Y');
        $end   = $this->ends_at->translatedFormat('d M Y');

        return $start === $end ? "pada {$start}" : "{$start} s/d {$end}";
    }
}
