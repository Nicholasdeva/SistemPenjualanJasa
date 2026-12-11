<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;

/**
 * Penjual hanya boleh mengelola jasanya sendiri.
 */
class ServicePolicy
{
    public function create(User $user): bool
    {
        return $user->isVerifiedSeller();
    }

    public function update(User $user, Service $service): bool
    {
        return (int) $user->id === (int) $service->seller_id;
    }

    public function delete(User $user, Service $service): bool
    {
        return (int) $user->id === (int) $service->seller_id;
    }
}
