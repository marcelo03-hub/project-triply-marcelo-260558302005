<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\Trip;
use App\Models\User;

class ExpensePolicy
{
    public function view(User $user, Expense $expense): bool
    {
        return $expense->trip !== null && $expense->trip->user_id === $user->id;
    }

    /**
     * Determine whether the user can create an expense for the given trip.
     */
    public function create(User $user, Trip $trip): bool
    {
        return $trip->user_id === $user->id;
    }

    public function update(User $user, Expense $expense): bool
    {
        return $expense->trip !== null && $expense->trip->user_id === $user->id;
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $expense->trip !== null && $expense->trip->user_id === $user->id;
    }
}
