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

        if (! $user || ! $user->is_active) {
            abort(403, "Votre compte n'est pas autorisé à accéder à cette page.");
        }

        if (! empty($roles) && ! $user->hasRole(...$roles) && ! $user->isAdmin()) {
            abort(403, "Vous n'avez pas la permission d'accéder à cette page.");
        }

        return $next($request);
    }
}
