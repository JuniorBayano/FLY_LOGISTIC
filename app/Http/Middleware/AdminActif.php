<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un admin désactivé par un super admin est coupé tout de suite : déconnecté à sa requête suivante.
 */
class AdminActif
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('admin')->user();

        if ($admin instanceof Admin && ! $admin->actif) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('connexion')->withErrors(['identifiant' => AuthService::COMPTE_DESACTIVE]);
        }

        return $next($request);
    }
}
