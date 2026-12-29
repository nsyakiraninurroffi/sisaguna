<?php

namespace App\Http\Requests\Donation;

use App\Models\FoodDonation;
use App\Services\FoodSafetyService;
use Carbon\Carbon;
use Closure;
use finfo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Throwable;

class StoreDonationRequest extends FormRequest
{
    /**
     * Memastikan hanya PIC yang diizinkan membuat donasi berdasarkan FoodDonationPolicy.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('create', FoodDonation::class);
    }

    /**
     * Normalisasi nilai checkbox sebelum validasi dijalankan.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'declaration_confirmed' => $this->boolean('declaration_confirmed'),
        ]);
    }

    /**
     * Aturan validasi input donasi makanan PIC sesuai aturan BGN.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'menu_name' => ['required', 'string', 'max:255'],
            'portions' => ['required', 'integer', 'min:1', 'max:1000'],
            'item_type' => ['required', Rule::in(['makanan_matang', 'kemasan'])],
            'food_condition' => ['required', Rule::in(['tersegel', 'dibuka', 'disajikan'])],
            'cooked_at' => [
                Rule::requiredIf(fn (): bool => $this->input('item_type') === 'makanan_matang'),
                'nullable',
                'date',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($this->input('item_type') !== 'makanan_matang' || $value === null || $value === '') {
                        return;
                    }

                    try {
                        $waktuMatang = Carbon::parse((string) $value, config('app.timezone'));
                    } catch (Throwable) {
                        return;
                    }

                    $sekarang = Carbon::now(config('app.timezone'));

                    if ($waktuMatang->greaterThan($sekarang)) {
                        $fail('Jam matang tidak boleh di masa depan.');

                        return;
                    }

                    if ($waktuMatang->lessThan($sekarang->copy()->subHours(24))) {
                        $fail('Jam matang tidak boleh lebih dari 24 jam yang lalu.');
                    }
                },
            ],
            'expiry_date' => [
                Rule::requiredIf(fn (): bool => $this->input('item_type') === 'kemasan'),
                'nullable',
                'date',
            ],
            // Validasi ekstensi, MIME sebenarnya, ukuran 2 MB, dan batas dimensi gambar
            'photo' => [
                'nullable',
                'file',
                'mimetypes:image/jpeg,image/png',
                'mimes:jpg,jpeg,png',
                'max:2048',
                'dimensions:min_width=50,min_height=50,max_width=4096,max_height=4096',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value instanceof UploadedFile || ! $value->isValid()) {
                        return;
                    }

                    $realPath = $value->getRealPath();
                    if ($realPath === false || ! is_file($realPath)) {
                        $fail('Berkas foto tidak dapat dibaca.');

                        return;
                    }

                    // Periksa tipe MIME sebenarnya dari isi biner berkas menggunakan finfo dan signature gambar
                    $detectedMime = (new finfo(FILEINFO_MIME_TYPE))->file($realPath);
                    $imageInfo = @getimagesize($realPath);
                    $allowedImageTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG];

                    if (! in_array($detectedMime, ['image/jpeg', 'image/png'], true)
                        || $imageInfo === false
                        || ! in_array($imageInfo[2], $allowedImageTypes, true)) {
                        $fail('Foto harus berupa berkas gambar JPG, JPEG, atau PNG yang valid.');
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
            'declaration_confirmed' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Validasi kondisional: pernyataan keamanan pangan wajib dicentang HANYA untuk jalur distribusi.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(FoodSafetyService $foodSafetyService): array
    {
        return [
            function (Validator $validator) use ($foodSafetyService): void {
                if ($validator->errors()->hasAny(['item_type', 'food_condition', 'cooked_at', 'expiry_date'])) {
                    return;
                }

                $safeUntil = $foodSafetyService->hitungBatasAman(
                    (string) $this->input('item_type'),
                    $this->input('cooked_at'),
                    $this->input('expiry_date')
                );

                $jalur = $foodSafetyService->tentukanJalur(
                    (string) $this->input('food_condition'),
                    $safeUntil
                );

                // Hanya jalur distribusi yang mewajibkan pernyataan penyimpanan makanan tertutup
                if ($jalur === 'distribusi' && ! $this->boolean('declaration_confirmed')) {
                    $validator->errors()->add(
                        'declaration_confirmed',
                        'Pernyataan keamanan pangan wajib dicentang untuk donasi jalur distribusi.'
                    );
                }
            },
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
            'menu_name.required' => 'Nama menu wajib diisi.',
            'menu_name.max' => 'Nama menu maksimal 255 karakter.',
            'portions.required' => 'Jumlah porsi wajib diisi.',
            'portions.integer' => 'Jumlah porsi harus berupa angka bulat.',
            'portions.min' => 'Jumlah porsi minimal 1 porsi.',
            'portions.max' => 'Jumlah porsi maksimal 1000 porsi.',
            'item_type.required' => 'Jenis makanan wajib dipilih.',
            'item_type.in' => 'Jenis makanan tidak valid.',
            'food_condition.required' => 'Kondisi makanan wajib dipilih.',
            'food_condition.in' => 'Kondisi makanan tidak valid.',
            'cooked_at.required' => 'Jam matang wajib diisi untuk makanan matang.',
            'cooked_at.date' => 'Format jam matang tidak valid.',
            'expiry_date.required' => 'Tanggal kedaluwarsa wajib diisi untuk produk kemasan.',
            'expiry_date.date' => 'Format tanggal kedaluwarsa tidak valid.',
            'photo.file' => 'Berkas foto tidak valid.',
            'photo.mimetypes' => 'Foto harus berupa gambar JPG, JPEG, atau PNG yang valid.',
            'photo.mimes' => 'Foto hanya boleh berformat JPG, JPEG, atau PNG.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.dimensions' => 'Dimensi foto harus antara 50x50 piksel hingga 4096x4096 piksel.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }
}
