<?php

namespace App\Policies;

use App\Models\FoodDonation;
use App\Models\User;

class FoodDonationPolicy
{
    /**
     * Menentukan apakah pengguna boleh melihat daftar donasi.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'pic'], true);
    }

    /**
     * Menentukan apakah pengguna boleh melihat detail donasi tertentu.
     */
    public function view(User $user, FoodDonation $foodDonation): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'pic') {
            return $foodDonation->pic_id === $user->id;
        }

        return false;
    }

    /**
     * Menentukan apakah pengguna boleh membuat donasi makanan baru.
     */
    public function create(User $user): bool
    {
        return $user->role === 'pic';
    }
}
