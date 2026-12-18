<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->aktif) {
            abort(403, 'Akun Anda tidak aktif atau tidak memiliki akses.');
        }

        if ($roles !== [] && ! $user->hasRole(...$roles)) {
            abort(403, 'Peran Anda tidak memiliki izin untuk membuka halaman ini.');
        }

        return $next($request);
    }
}
