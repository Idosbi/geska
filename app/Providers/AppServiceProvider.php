<?php

namespace App\Providers;

use App\Support\Settings;
use Illuminate\Support\Carbon;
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
        // Dates affichées en français ("septembre 2026", "il y a 2 heures")
        Carbon::setLocale(config('app.locale'));

        // Réglages enregistrés depuis l'admin : remplacent ceux de config/geska.php
        Settings::apply();
    }
}
