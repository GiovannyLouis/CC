<?php

namespace App\Providers;

use App\Services\SupabaseService;
use Illuminate\Support\Facades\Auth;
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
        Auth::provider('supabase', function ($app, array $config) {
            return new SupabaseUserProvider($app->make(SupabaseService::class));
        });
    }
}
