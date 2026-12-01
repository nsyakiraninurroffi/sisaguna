<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class VerifyMitraRequest extends FormRequest
{
    /**
     * Memastikan hanya admin yang diizinkan memverifikasi atau mencabut verifikasi mitra.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var User|null $mitra */
        $mitra = $this->route('mitra');

        return $user !== null && $mitra !== null && $user->can('verifyMitra', $mitra);
    }

    /**
     * Aturan validasi verifikasi mitra.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }
}
