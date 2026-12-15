<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DriveBackup;
use App\Models\User;

class DriveBackupPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function delete(User $user, DriveBackup $backup): bool
    {
        return $user->id === $backup->user_id;
    }
}
