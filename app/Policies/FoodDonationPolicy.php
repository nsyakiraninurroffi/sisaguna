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
        if (in_array($user->role, ['admin', 'pic'], true)) {
            return true;
        }

        return $user->role === 'mitra' && (bool) $user->is_verified;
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

        if ($user->role === 'mitra' && (bool) $user->is_verified) {
            if ($foodDonation->status === 'tersedia' && $foodDonation->route === $user->mitra_type) {
                return true;
            }

            if ($foodDonation->relationLoaded('claims')) {
                return $foodDonation->claims->contains('mitra_id', $user->id);
            }

            return $foodDonation->claims()->where('mitra_id', $user->id)->exists();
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

    /**
     * Menentukan apakah pengguna boleh mengklaim donasi (hanya mitra terverifikasi).
     */
    public function claim(User $user, FoodDonation $foodDonation): bool
    {
        return $user->role === 'mitra' && (bool) $user->is_verified;
    }

    /**
     * Menentukan apakah pengguna boleh mengekspor laporan CSV donasi (hanya admin).
     */
    public function export(User $user): bool
    {
        return $user->role === 'admin';
    }
}
