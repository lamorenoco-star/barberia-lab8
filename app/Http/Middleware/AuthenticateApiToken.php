<?php

namespace App\Http\Middleware;

use App\Http\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    /**
     * Exige un token Bearer válido y activo en las rutas /api/v1.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = ApiToken::user($request->bearerToken());

        if (! $user || ! $user->active) {
            return response()->json(['message' => 'Token inválido o vencido.'], 401);
        }

        Auth::setUser($user);

        return $next($request);
    }
}
