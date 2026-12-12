<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrototypeController extends Controller
{
    /** HU01: catálogo de demostración y profesionales disponibles. */
    public function catalog(Request $request): JsonResponse
    {
        return response()->json([
            'services' => Service::active()->orderBy('name')->get(['id', 'name', 'price', 'duration_minutes']),
            'barbers' => User::barbers()->where('active', true)->where('attention_mode', 'citas')
                ->when(! $request->user()->isAdmin(), fn ($q) => $q->whereKey($request->user()->id))
                ->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function slots(Request $request): JsonResponse
    {
        $data = $request->validate([
            'barber_id' => ['required', 'integer', 'exists:users,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);
        abort_unless($request->user()->isAdmin() || $request->user()->id === (int) $data['barber_id'], 403);
        $barber = User::barbers()->where('active', true)->where('attention_mode', 'citas')->findOrFail($data['barber_id']);
        $service = Service::active()->findOrFail($data['service_id']);
        return response()->json(['slots' => $barber->offersService($service->id) ? Appointment::availableTimes($barber, $data['date'], null, $service) : []]);
    }

    /** HU03: agenda propia; el administrador puede consultar toda la agenda. */
    public function index(Request $request): JsonResponse
    {
        $appointments = Appointment::query()->with(['barber:id,name', 'service:id,name'])
            ->when(! $request->user()->isAdmin(), fn ($q) => $q->where('barber_id', $request->user()->id))
            ->orderBy('appointment_date')->orderBy('appointment_time')->get()
            ->map(fn ($a) => [
                'id' => $a->id, 'client_name' => $a->client_name, 'date' => $a->appointment_date->format('Y-m-d'),
                'time' => substr($a->appointment_time, 0, 5), 'status' => $a->status,
                'barber' => $a->barber?->name, 'service' => $a->service?->name,
            ]);
        return response()->json(['data' => $appointments]);
    }

    public function overview(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403, 'Solo el administrador puede consultar la agenda global.');
        return $this->index($request);
    }
}
