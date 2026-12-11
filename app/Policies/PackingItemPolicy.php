<?php

namespace App\Policies;

use App\Models\PackingItem;
use App\Models\Trip;
use App\Models\User;

class PackingItemPolicy
{
    public function view(User $user, PackingItem $packingItem): bool
    {
        return $packingItem->trip !== null && $packingItem->trip->user_id === $user->id;
    }

    public function create(User $user, ?Trip $trip = null): bool
    {
        return $trip !== null && $trip->user_id === $user->id;
    }

    public function update(User $user, PackingItem $packingItem): bool
    {
        return $packingItem->trip !== null && $packingItem->trip->user_id === $user->id;
    }

    public function delete(User $user, PackingItem $packingItem): bool
    {
        return $packingItem->trip !== null && $packingItem->trip->user_id === $user->id;
    }
}
