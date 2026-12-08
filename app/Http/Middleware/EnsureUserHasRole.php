<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Pemakaian di route:
     *   ->middleware('role:admin')
     *   ->middleware('role:admin,user')   // salah satu dari beberapa role
     *
     * Harus dipasang SETELAH middleware 'auth' agar $request->user() terisi.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user && in_array($user->role?->value, $roles, true), 403);

        return $next($request);
    }
}
