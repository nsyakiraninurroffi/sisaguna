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
use Illuminate\Support\Facades\Gate;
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
        // Daftarkan policy otorisasi model secara eksplisit
        Gate::policy(FoodDonation::class, FoodDonationPolicy::class);
        Gate::policy(Claim::class, ClaimPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(ActivityLog::class, ActivityLogPolicy::class);
    }
}
