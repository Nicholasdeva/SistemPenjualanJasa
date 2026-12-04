<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'avatar_url'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function sellerProfile()
    {
        return $this->hasOne(SellerProfile::class);
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    public function isVerifiedSeller(): bool
    {
        return $this->role === 'seller' && (bool) optional($this->sellerProfile)->is_verified;
    }

    public function hasCompletedSellerProfile(): bool
    {
        $profile = $this->sellerProfile;

        return $profile !== null
            && filled($profile->ktp_number)
            && filled($profile->bank_name)
            && filled($profile->bank_account);
    }

    public function avatarSrc(): ?string
    {
        if (! $this->avatar_url) {
            return null;
        }

        return str_starts_with($this->avatar_url, 'http')
            ? $this->avatar_url
            : asset('storage/' . ltrim($this->avatar_url, '/'));
    }

    public function services()
    {
        return $this->hasMany(Service::class, 'seller_id');
    }

    public function buyerOrders()
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    public function withdrawals()
    {
        return $this->hasMany(Withdrawal::class, 'seller_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'blocked_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}