<?php

namespace App\Http\Requests\Claim;

use App\Models\Claim;
use Illuminate\Foundation\Http\FormRequest;

class RejectClaimRequest extends FormRequest
{
    /**
     * Memastikan hanya mitra pemilik klaim (dan terverifikasi) yang boleh menolak klaim.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Claim|null $claim */
        $claim = $this->route('claim');

        return $user !== null && $claim !== null && $user->can('process', $claim);
    }

    /**
     * Aturan validasi penolakan serah terima (alasan wajib diisi).
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'reject_reason' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Pesan kesalahan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reject_reason.required' => 'Alasan penolakan serah terima wajib diisi.',
            'reject_reason.max' => 'Alasan penolakan maksimal 255 karakter.',
        ];
    }
}
