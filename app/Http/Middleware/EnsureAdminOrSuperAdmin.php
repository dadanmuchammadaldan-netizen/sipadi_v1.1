<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminOrSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasAdminPrivileges()) {
            abort(403, 'Akses terbatas untuk Administrator dan Superadministrator.');
        }

        return $next($request);
    }
}
