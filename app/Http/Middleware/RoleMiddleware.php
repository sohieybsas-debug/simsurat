<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */

    public function handle($request, Closure $next, ...$roles)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $userRole = User::normalizeRole((string) Auth::user()->role);
        $allowedRoles = array_map(
            fn ($role) => User::normalizeRole((string) $role),
            $roles
        );

        if (!in_array($userRole, $allowedRoles, true)) {
            abort(403, 'Akses ditolak');
        }

        return $next($request);
    }
}
