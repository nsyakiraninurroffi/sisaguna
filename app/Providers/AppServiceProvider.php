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
use App\Support\Angka;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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

        // Daftarkan policy otorisasi model secara eksplisit
        Gate::policy(FoodDonation::class, FoodDonationPolicy::class);
        Gate::policy(Claim::class, ClaimPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(ActivityLog::class, ActivityLogPolicy::class);
    }
}
