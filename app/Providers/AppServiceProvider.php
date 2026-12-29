<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use App\Policies\ActivityLogPolicy;
use App\Policies\ClaimPolicy;
use App\Policies\FoodDonationPolicy;
use App\Policies\UserPolicy;
use App\Services\DonationMatchingService;
use App\Support\Angka;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Cegah lazy loading (N+1) secara ketat di environment non-production
        Model::preventLazyLoading(! $this->app->isProduction());

        // Directive Blade untuk format angka Indonesia (ribuan titik, desimal koma)
        Blade::directive('angka', function (string $expression): string {
            return '<?php echo \\'.Angka::class."::format({$expression}); ?>";
        });

        // Rate limit tambahan untuk aksi sensitif (buat donasi, klaim, selesai, tolak)
        RateLimiter::for('sensitive-actions', function (Request $request): Limit {
            return Limit::perMinute(30)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        // Batas permintaan API: umum per pengguna, login per IP
        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) ($request->user()?->id ?: $request->ip()));
        });
        RateLimiter::for('api-login', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) $request->ip());
        });

        // Rate limit khusus polling daftar donasi mitra
        RateLimiter::for('mitra-feed', function (Request $request): Limit {
            return Limit::perMinute(30)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        // Rate limit pembaruan langsung: dicek tiap beberapa detik, jadi lebih longgar dari aksi sensitif
        RateLimiter::for('live-updates', function (Request $request): Limit {
            return Limit::perMinute(40)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        // Asisten AI: dibatasi ketat per pengguna agar kuota Gemini tidak terkuras
        RateLimiter::for('asisten', function (Request $request): Limit {
            return Limit::perMinute(12)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        // Sisipkan jumlah donasi tersedia pada navigasi khusus mitra terverifikasi
        View::composer('layouts.app', function (\Illuminate\View\View $view): void {
            $user = auth()->user();

            if (! $user instanceof User || $user->role !== 'mitra' || ! $user->is_verified) {
                $view->with('mitraAvailableCount', 0);

                return;
            }

            $data = $view->getData();
            if (array_key_exists('mitraAvailableCount', $data)) {
                return;
            }

            $view->with(
                'mitraAvailableCount',
                app(DonationMatchingService::class)->jumlahTersediaUntukMitra($user)
            );
        });

        // Daftarkan policy otorisasi model secara eksplisit
        Gate::policy(FoodDonation::class, FoodDonationPolicy::class);
        Gate::policy(Claim::class, ClaimPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(ActivityLog::class, ActivityLogPolicy::class);
    }
}
