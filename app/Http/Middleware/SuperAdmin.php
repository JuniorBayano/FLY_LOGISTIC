<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages réservées aux super admins (Paramètres, comptes admins) : un admin simple revient au tableau de bord.
 */
class SuperAdmin
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('admin')->user();

        if (! $admin instanceof Admin || ! $admin->super_admin) {
            return redirect('/admin');
        }

        return $next($request);
    }
}
