<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * Define the routes for the application.
     *
     * @return void
     */
    public function boot()
    {
        $this->routes(function () {
            Route::middleware('web')
                ->group(base_path('routes/web.php'));

            Route::prefix('api')
                // ->middleware('api')
                ->group(base_path('routes/api/playground.php'));

            Route::prefix('playground')
                // ->middleware('web')
                ->group(base_path('routes/playground.php'));
        });
    }
    
    public function register()
    {
        // Register any services here.
    
    }

    public function map()
    {
        // Add custom route mapping here if necessary.
    }
}