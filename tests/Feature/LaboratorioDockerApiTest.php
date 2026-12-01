<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Database\Seeders\LaboratorioDockerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaboratorioDockerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_salud_es_publica(): void
    {
        $this->getJson('/api/v1/salud')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('service', 'barberia-api');
    }

    public function test_login_y_creacion_de_cita_respetan_las_reglas_del_backend(): void
    {
        config([
            'app.jwt_secret' => 'firma-ficticia-para-phpunit',
            'app.lab8_password' => 'acceso-ficticio-phpunit',
        ]);
        try {
            $this->app->instance('env', 'local');
            $this->seed(LaboratorioDockerSeeder::class);
        } finally {
            $this->app->instance('env', 'testing');
        }
        $this->travelTo(now()->setDate(2026, 12, 1)->setTime(8, 0));
        $barber = User::query()->where('email', 'barbero.lab8@example.test')->sole();
        $service = Service::query()->where('name', 'Corte Laboratorio 8')->sole();
        $appointment = [
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'client_name' => 'Cliente ficticio Lab 8',
            'client_phone' => '3000000000',
            'appointment_date' => '2026-12-03',
            'appointment_time' => '10:00',
        ];

        $this->postJson('/api/v1/citas', $appointment)->assertUnauthorized();
        $session = $this->postJson('/api/v1/login', [
            'email' => $barber->email,
            'password' => 'acceso-ficticio-phpunit',
        ])->assertOk()->assertJsonPath('token_type', 'Bearer');

        $this->withToken($session->json('token'))
            ->postJson('/api/v1/citas', $appointment)
            ->assertCreated()
            ->assertJsonPath('data.status', 'pendiente');

        $this->assertDatabaseHas('appointments', [
            'client_name' => 'Cliente ficticio Lab 8',
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'status' => 'pendiente',
        ]);

        $this->withToken($session->json('token'))
            ->postJson('/api/v1/citas', $appointment)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('appointment_time');

        $this->assertDatabaseCount('appointments', 1);
    }
}
