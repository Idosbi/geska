<?php

namespace App\Providers;

use App\Support\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
        // Dates affichées en français ("septembre 2026", "il y a 2 heures")
        Carbon::setLocale(config('app.locale'));

        // Réglages enregistrés depuis l'admin : remplacent ceux de config/geska.php
        Settings::apply();

        // Vérification d'un numéro (`throttle:verify`) : 20 par minute, compteur commun à
        // /verifier et à la vue d'ensemble, pour qu'on ne puisse pas énumérer les numéros.
        // Afficher ces pages sans vérifier de numéro ne compte pas.
        RateLimiter::for('verify', fn (Request $request) => $request->filled('identifier')
            ? Limit::perMinute(20)->by($request->user()?->id ?: $request->ip())
            : Limit::none());
    }
}
