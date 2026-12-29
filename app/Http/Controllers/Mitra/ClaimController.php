<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Http\Requests\Claim\CancelClaimRequest;
use App\Http\Requests\Claim\CompleteClaimRequest;
use App\Http\Requests\Claim\RejectClaimRequest;
use App\Http\Requests\Claim\StoreClaimRequest;
use App\Models\Claim;
use App\Models\FoodDonation;
use App\Services\ClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClaimController extends Controller
{
    public function __construct(
        private readonly ClaimService $claimService
    ) {}

    /**
     * Menampilkan riwayat klaim milik mitra yang sedang login.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Claim::class);

        return view('mitra.claims.index', [
            'claims' => $this->claimService->daftarKlaimUntukMitra($request->user(), 10),
        ]);
    }

    /**
     * Memproses klaim donasi oleh mitra melalui ClaimService.
     */
    public function store(StoreClaimRequest $request, FoodDonation $foodDonation): RedirectResponse
    {
        $this->claimService->klaim($request->user(), $foodDonation);

        return redirect()
            ->route('mitra.claims.index')
            ->with('success', 'Donasi berhasil diklaim. Silakan segera lakukan penjemputan sebelum batas waktu aman.');
    }

    /**
     * Menandai klaim selesai setelah serah terima dilakukan.
     */
    public function complete(CompleteClaimRequest $request, Claim $claim): RedirectResponse
    {
        $this->claimService->selesaikan($request->user(), $claim);

        return redirect()
            ->route('mitra.claims.index')
            ->with('success', 'Serah terima donasi berhasil dikonfirmasi selesai.');
    }

    /**
     * Menolak serah terima donasi dengan alasan wajib.
     */
    public function reject(RejectClaimRequest $request, Claim $claim): RedirectResponse
    {
        $this->claimService->tolak(
            $request->user(),
            $claim,
            (string) $request->validated('reject_reason')
        );

        return redirect()
            ->route('mitra.claims.index')
            ->with('success', 'Penolakan serah terima donasi berhasil dicatat.');
    }

    /**
     * Membatalkan klaim yang belum diambil agar donasi bisa dijemput mitra lain.
     */
    public function cancel(CancelClaimRequest $request, Claim $claim): RedirectResponse
    {
        $this->claimService->batalkan($request->user(), $claim);

        return redirect()
            ->route('mitra.claims.index')
            ->with('success', 'Klaim dibatalkan. Donasi dikembalikan agar bisa diambil mitra lain.');
    }
}
