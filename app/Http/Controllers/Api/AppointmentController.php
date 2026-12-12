<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    /**
     * POST /api/v1/citas: crea una cita (recurso del dominio) para el usuario autenticado.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'barber_id' => ['required', 'integer', 'exists:users,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'client_name' => ['required', 'string', 'max:120'],
            'client_phone' => ['required', 'string', 'max:30'],
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        abort_unless($request->user()->isAdmin() || $request->user()->id === (int) $data['barber_id'], 403, 'Solo puedes reservar en tu propia agenda.');
        $service = Service::active()->findOrFail($data['service_id']);

        $appointment = Appointment::reserveSlot($data + [
            'status' => 'pendiente',
            'service_price' => $service->price,
        ]);

        return response()->json([
            'message' => 'Cita creada.',
            'data' => $appointment,
        ], 201);
    }
}
