<?php

namespace App\Http\Requests\Claim;

use App\Models\Claim;
use App\Models\FoodDonation;
use Illuminate\Foundation\Http\FormRequest;

class StoreClaimRequest extends FormRequest
{
    /**
     * Memastikan hanya mitra terverifikasi yang diizinkan mengklaim donasi.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var FoodDonation|null $donation */
        $donation = $this->route('foodDonation');

        return $user !== null
            && $user->can('create', Claim::class)
            && $donation !== null
            && $user->can('claim', $donation);
    }

    /**
     * Aturan validasi permintaan klaim.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }
}
