<?php

namespace App\Providers;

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
<<<<<<< HEAD
        \Illuminate\Support\Facades\View::composer('layout', \App\View\Composers\NavComposer::class);
=======
        //
>>>>>>> origin/main
    }
}
