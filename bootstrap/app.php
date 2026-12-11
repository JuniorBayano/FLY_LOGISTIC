<?php

use App\Http\Middleware\AdminActif;
use App\Http\Middleware\EnTetesSecurite;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SuperAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            EnTetesSecurite::class,
        ]);

        $middleware->alias([
            'admin.actif' => AdminActif::class,
            'super.admin' => SuperAdmin::class,
        ]);

        // Pas connecté : page de connexion. Connecté mais dans le mauvais espace : renvoyé vers son propre espace.
        $middleware->redirectGuestsTo(fn (Request $request): string => match (true) {
            Auth::guard('admin')->check() => '/admin',
            Auth::guard('client')->check() => '/mes-colis',
            default => route('connexion'),
        });

        // Déjà connecté sur une page de connexion / inscription : directement vers son espace
        $middleware->redirectUsersTo(fn (): string => Auth::guard('admin')->check() ? '/admin' : '/mes-colis');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
