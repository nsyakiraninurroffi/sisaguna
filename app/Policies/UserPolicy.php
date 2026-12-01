<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Menentukan apakah pengguna boleh melihat daftar seluruh mitra.
     */
    public function viewAnyMitra(User $user): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Menentukan apakah admin boleh memverifikasi atau mencabut verifikasi akun mitra.
     */
    public function verifyMitra(User $user, User $target): bool
    {
        return $user->role === 'admin' && $target->role === 'mitra';
    }
}
