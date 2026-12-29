<?php

namespace App\Http\Controllers;

use App\Http\Requests\AsistenTanyaRequest;
use App\Services\AsistenService;
use App\Services\GeminiClient;
use Illuminate\Http\JsonResponse;

class AsistenController extends Controller
{
    public function __construct(
        private readonly AsistenService $asistenService,
        private readonly GeminiClient $gemini
    ) {}

    /**
     * Menjawab pertanyaan pengguna (hanya Gemini; 503 bila tidak tersedia).
     */
    public function tanya(AsistenTanyaRequest $request): JsonResponse
    {
        if (! $this->gemini->tersedia()) {
            return $this->tidakTersedia();
        }

        $jawaban = $this->asistenService->jawab(
            $request->user(),
            $request->string('pertanyaan')->toString(),
            (array) $request->validated('riwayat', [])
        );

        if ($jawaban === null) {
            return $this->tidakTersedia();
        }

        return response()->json(['jawaban' => $jawaban])->header('Cache-Control', 'no-store, private');
    }

    /**
     * Ringkasan dampak untuk admin dari angka agregat dashboard.
     */
    public function ringkasan(): JsonResponse
    {
        $ringkasan = $this->gemini->tersedia() ? $this->asistenService->ringkasanDampak() : null;

        if ($ringkasan === null) {
            return $this->tidakTersedia();
        }

        return response()->json(['ringkasan' => $ringkasan])->header('Cache-Control', 'no-store, private');
    }

    /**
     * Gemini belum dikonfigurasi, gagal, atau kuotanya habis.
     */
    private function tidakTersedia(): JsonResponse
    {
        return response()
            ->json(['pesan' => config('asisten.nama').' lagi tidak bisa menjawab. Coba lagi beberapa saat lagi ya.'], 503)
            ->header('Cache-Control', 'no-store, private');
    }
}
