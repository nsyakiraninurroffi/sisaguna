<?php

namespace App\Providers;

use App\Models\Claim;
use App\Models\FoodDonation;
use App\Policies\ClaimPolicy;
use App\Policies\FoodDonationPolicy;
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
    }
}
