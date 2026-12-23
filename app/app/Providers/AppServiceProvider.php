<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;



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
        // Same lifetime as the access_token cookie
        Passport::personalAccessTokensExpireIn(now()->addDay());

        Gate::define('isStaff', function ($user) {
        return $user->is_staff === true;
    });
    }
}
