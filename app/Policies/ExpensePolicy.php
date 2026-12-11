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

    public function create(User $user, ?Trip $trip = null): bool
    {
        return $trip !== null && $trip->user_id === $user->id;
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
