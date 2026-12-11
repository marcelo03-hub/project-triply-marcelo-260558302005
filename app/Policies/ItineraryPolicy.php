<?php

namespace App\Policies;

use App\Models\Itinerary;
use App\Models\Trip;
use App\Models\User;

class ItineraryPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Itinerary $itinerary): bool
    {
        return $itinerary->trip !== null && $itinerary->trip->user_id === $user->id;
    }

    /**
     * Determine whether the user can create an itinerary for the given trip.
     */
    public function create(User $user, Trip $trip): bool
    {
        return $trip->user_id === $user->id;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Itinerary $itinerary): bool
    {
        return $itinerary->trip !== null && $itinerary->trip->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Itinerary $itinerary): bool
    {
        return $itinerary->trip !== null && $itinerary->trip->user_id === $user->id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Itinerary $itinerary): bool
    {
        return $itinerary->trip !== null && $itinerary->trip->user_id === $user->id;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Itinerary $itinerary): bool
    {
        return $itinerary->trip !== null && $itinerary->trip->user_id === $user->id;
    }
}
