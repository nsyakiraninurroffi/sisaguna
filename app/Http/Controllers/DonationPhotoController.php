<?php

namespace App\Http\Controllers;

use App\Models\FoodDonation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class DonationPhotoController extends Controller
{
    /**
     * Menyajikan foto donasi dari disk private hanya kepada pengguna yang berhak sesuai Policy.
     */
    public function __invoke(FoodDonation $foodDonation): Response
    {
        Gate::authorize('view', $foodDonation);

        $photoPath = $foodDonation->photo_path;

        if (! $photoPath || ! Storage::disk('private')->exists($photoPath)) {
            abort(404, 'Foto donasi tidak ditemukan.');
        }

        return Storage::disk('private')->response(
            $photoPath,
            basename($photoPath),
            [
                'Cache-Control' => 'private, no-store, max-age=0',
            ]
        );
    }
}
