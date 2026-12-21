<?php

namespace App\Policies;

use App\Models\Claim;
use App\Models\User;

class ClaimPolicy
{
    /**
     * Menentukan apakah mitra boleh mengakses daftar klaim miliknya.
     */
    public function viewAny(User $user): bool
    {
        return $this->isVerifiedMitra($user);
    }

    /**
     * Menentukan apakah mitra boleh mengajukan klaim baru.
     */
    public function create(User $user): bool
    {
        return $this->isVerifiedMitra($user);
    }

    /**
     * Menentukan apakah mitra boleh melihat detail klaim miliknya sendiri.
     */
    public function view(User $user, Claim $claim): bool
    {
        return $this->isVerifiedMitra($user) && $claim->mitra_id === $user->id;
    }

    /**
     * Menentukan apakah mitra boleh memperbarui/memproses klaim miliknya sendiri.
     */
    public function update(User $user, Claim $claim): bool
    {
        return $this->process($user, $claim);
    }

    /**
     * Menentukan apakah mitra boleh menyelesaikan atau menolak serah terima klaim miliknya.
     */
    public function process(User $user, Claim $claim): bool
    {
        return $this->isVerifiedMitra($user) && $claim->mitra_id === $user->id;
    }

    /**
     * Menentukan apakah mitra boleh membatalkan klaim miliknya yang belum diambil.
     */
    public function cancel(User $user, Claim $claim): bool
    {
        return $this->process($user, $claim);
    }

    /**
     * Memeriksa status peran mitra dan kelengkapan verifikasi admin.
     */
    private function isVerifiedMitra(User $user): bool
    {
        return $user->role === 'mitra' && (bool) $user->is_verified;
    }
}
