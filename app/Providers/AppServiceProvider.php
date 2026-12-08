<?php

namespace App\Providers;

use App\Models\SharedPersonalAccessToken;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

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
        if (config('shared_auth.enabled')) {
            Sanctum::usePersonalAccessTokenModel(SharedPersonalAccessToken::class);
        }
    }
}
