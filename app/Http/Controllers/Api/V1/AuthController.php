<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ApiLoginRequest;
use App\Http\Resources\UserResource;
use App\Models\ApiToken;
use App\Services\ApiTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly ApiTokenService $tokenService) {}

    /**
     * Menukar email dan kata sandi dengan token akses.
     */
    public function login(ApiLoginRequest $request): JsonResponse
    {
        $hasil = $this->tokenService->masuk(
            $request,
            (string) $request->validated('email'),
            (string) $request->validated('password'),
            (string) ($request->validated('device_name') ?? 'Aplikasi SisaGuna'),
        );

        return response()->json([
            'token' => $hasil['token'],
            'token_type' => 'Bearer',
            'expires_at' => $hasil['expires_at']->toIso8601String(),
            'user' => new UserResource($hasil['user']),
        ]);
    }

    /**
     * Mencabut token yang sedang dipakai.
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var ApiToken $token */
        $token = $request->attributes->get('api_token');
        $this->tokenService->cabut($token);

        return response()->json(['message' => 'Anda sudah keluar.']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
