<?php

namespace App\Http\Controllers\Api;

use App\Http\ApiToken;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * POST /api/v1/login: valida las credenciales del panel y devuelve un token Bearer.
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Credenciales inválidas.'], 401);
        }

        if (! $user->active) {
            return response()->json(['message' => 'El usuario está inactivo.'], 403);
        }

        return response()->json([
            'token' => ApiToken::issue($user),
            'token_type' => 'Bearer',
            'expires_in' => (int) config('app.jwt_ttl', 3600),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }
}
