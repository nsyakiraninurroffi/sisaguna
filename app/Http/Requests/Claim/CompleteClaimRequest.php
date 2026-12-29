<?php

namespace App\Http\Requests\Claim;

use App\Models\Claim;
use Illuminate\Foundation\Http\FormRequest;

class CompleteClaimRequest extends FormRequest
{
    /**
     * Memastikan hanya mitra pemilik klaim (dan terverifikasi) yang boleh menyelesaikan klaim.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Claim|null $claim */
        $claim = $this->route('claim');

        return $user !== null && $claim !== null && $user->can('process', $claim);
    }

    /**
     * Aturan validasi konfirmasi serah terima selesai.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }
}
