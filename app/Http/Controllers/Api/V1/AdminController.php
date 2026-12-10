<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivityLogFilterRequest;
use App\Http\Requests\Admin\VerifyMitraRequest;
use App\Http\Resources\ActivityLogResource;
use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\AdminService;
use App\Services\ImpactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AdminController extends Controller
{
    public function __construct(
        private readonly AdminService $adminService,
        private readonly ImpactService $impactService
    ) {}

    public function impact(): JsonResponse
    {
        Gate::authorize('viewAnyMitra', User::class);

        return response()->json(['data' => $this->impactService->ringkasanDampak()]);
    }

    public function mitra(): AnonymousResourceCollection
    {
        Gate::authorize('viewAnyMitra', User::class);

        return UserResource::collection($this->adminService->daftarMitra(10));
    }

    public function verify(VerifyMitraRequest $request, User $mitra): UserResource
    {
        return new UserResource($this->adminService->verifikasiMitra($request->user(), $mitra));
    }

    public function revoke(VerifyMitraRequest $request, User $mitra): UserResource
    {
        return new UserResource($this->adminService->cabutVerifikasiMitra($request->user(), $mitra));
    }

    public function logs(ActivityLogFilterRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', ActivityLog::class);

        return ActivityLogResource::collection(
            $this->adminService->daftarLog($request->validated('action'), 20)
        );
    }
}
