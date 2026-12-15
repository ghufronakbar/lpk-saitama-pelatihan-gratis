<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batasi route untuk satu peran. Pemakaian: ->middleware('role:admin').
 *
 * Kunjungan GET dari peran lain diarahkan ke halaman awal perannya
 * (bukan 403) agar tidak membingungkan; request lain ditolak 403.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        if ($user->role === UserRole::from($role)) {
            return $next($request);
        }

        if ($request->isMethod('GET') && ! $request->expectsJson()) {
            return redirect($user->homePath());
        }

        abort(403);
    }
}
