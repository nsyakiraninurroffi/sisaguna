<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Klien tipis ke Gemini API memakai HTTP client bawaan Laravel (tanpa library tambahan).
 *
 * Kunci dikirim lewat header (bukan query string) agar tidak tercatat di log akses, dan galat
 * hanya dicatat status HTTP-nya, tidak pernah isi percakapan maupun kunci.
 */
class GeminiClient
{
    /**
     * Apakah kunci API sudah diisi di .env.
     */
    public function tersedia(): bool
    {
        return filled(config('asisten.gemini.api_key'));
    }

    /**
     * Meminta jawaban teks dari Gemini. Mengembalikan null bila kunci kosong, jaringan gagal,
     * kuota habis, atau jawaban diblokir/kosong, sehingga pemanggil beralih ke jawaban cadangan.
     *
     * @param  list<array{role: string, text: string}>  $percakapan  Peran 'user' atau 'model', berselang-seling, diakhiri 'user'
     */
    public function hasilkan(string $instruksiSistem, array $percakapan, float $suhu = 0.3): ?string
    {
        if (! $this->tersedia() || $percakapan === []) {
            return null;
        }

        $model = (string) config('asisten.gemini.model');
        $alamat = rtrim((string) config('asisten.gemini.base_url'), '/')."/models/{$model}:generateContent";

        try {
            $respons = Http::withHeaders(['x-goog-api-key' => (string) config('asisten.gemini.api_key')])
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('asisten.gemini.timeout', 12))
                ->post($alamat, [
                    'system_instruction' => ['parts' => [['text' => $instruksiSistem]]],
                    'contents' => array_map(
                        static fn (array $pesan): array => [
                            'role' => $pesan['role'],
                            'parts' => [['text' => $pesan['text']]],
                        ],
                        $percakapan
                    ),
                    'generationConfig' => [
                        'temperature' => $suhu,
                        'maxOutputTokens' => (int) config('asisten.gemini.maks_token_jawaban', 600),
                    ],
                ]);
        } catch (ConnectionException) {
            Log::warning('Gemini tidak terjangkau, memakai jawaban cadangan.');

            return null;
        }

        if (! $respons->successful()) {
            Log::warning('Gemini menolak permintaan, memakai jawaban cadangan.', ['status' => $respons->status()]);

            return null;
        }

        $bagian = (array) data_get($respons->json(), 'candidates.0.content.parts', []);
        $teks = trim(collect($bagian)->pluck('text')->filter(fn ($t): bool => is_string($t))->implode(''));

        return $teks === '' ? null : $teks;
    }
}
