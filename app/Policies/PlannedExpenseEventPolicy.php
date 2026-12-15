<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PlannedExpenseEvent;
use App\Models\User;

class PlannedExpenseEventPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function delete(User $user, PlannedExpenseEvent $event): bool
    {
        return $user->id === $event->user_id;
    }
}
