<?php

namespace App\Policies;

use App\Models\User;

class ActivityLogPolicy
{
    /**
     * Menentukan apakah pengguna boleh melihat daftar seluruh log aktivitas sistem.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin';
    }
}
