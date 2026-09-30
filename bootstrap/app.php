<?php

use App\Http\Middleware\EnsureNotSuspended;
use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Réserve un espace à un rôle : ->middleware(['auth', 'role:citizen'])
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);

        // Compte suspendu par l'admin : déconnecté même avec une session ouverte
        $middleware->web(append: [EnsureNotSuspended::class]);

        // Utilisateur déjà connecté qui revient sur /login ou /register :
        // renvoyé vers l'espace de son rôle
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
