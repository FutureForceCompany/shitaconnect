<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ShitaConnect is a closed network: only members whose professional status
 * has been verified by the Shita team can use it.
 */
class EnsureAccountIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isApproved()) {
            return $request->expectsJson()
                ? abort(403, 'Votre compte est en attente de vérification.')
                : redirect()->route('pending');
        }

        return $next($request);
    }
}
