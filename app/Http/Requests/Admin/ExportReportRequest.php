<?php

namespace App\Http\Requests\Admin;

use App\Models\FoodDonation;
use Illuminate\Foundation\Http\FormRequest;

class ExportReportRequest extends FormRequest
{
    /**
     * Memastikan hanya admin yang diizinkan mengekspor laporan CSV melalui FoodDonationPolicy.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('export', FoodDonation::class);
    }

    /**
     * Aturan validasi filter tanggal mulai dan tanggal akhir ekspor laporan.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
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
            'start_date.date' => 'Format tanggal mulai tidak valid.',
            'end_date.date' => 'Format tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
        ];
    }
}
