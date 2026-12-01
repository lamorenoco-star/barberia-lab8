<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    /**
     * GET /api/v1/salud: responde 200 sin autenticación y sin tocar la base de datos,
     * para que el contenedor pueda probarse aunque la API arranque sola (Parte 2).
     */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => 'barberia-api',
            'version' => env('APP_VERSION', '0.8.0'),
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
