<?php

namespace App\Http\Requests\Asisten;

use Illuminate\Foundation\Http\FormRequest;

class TanyaRequest extends FormRequest
{
    /**
     * Semua pengguna yang sudah masuk boleh bertanya; akses rute dijaga middleware auth dan throttle.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'pertanyaan' => ['required', 'string', 'min:2', 'max:'.(int) config('asisten.maks_pertanyaan', 500)],
            'riwayat' => ['nullable', 'array', 'max:'.(int) config('asisten.maks_riwayat', 6)],
            'riwayat.*.peran' => ['required', 'string', 'in:user,model'],
            'riwayat.*.teks' => ['required', 'string', 'max:'.(int) config('asisten.maks_teks_riwayat', 800)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pertanyaan.required' => 'Tulis pertanyaanmu dulu.',
            'pertanyaan.min' => 'Pertanyaan terlalu pendek.',
            'pertanyaan.max' => 'Pertanyaan maksimal :max karakter.',
        ];
    }
}
