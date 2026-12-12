<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Database\Seeders\LaboratorioDockerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrototypeFinalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.jwt_secret' => 'firma-ficticia-de-pruebas', 'app.lab8_password' => 'acceso-ficticio-de-pruebas']);
        $this->app->instance('env', 'local');
        try { $this->seed(LaboratorioDockerSeeder::class); }
        finally { $this->app->instance('env', 'testing'); }
        $this->travelTo(now()->setDate(2026, 12, 1)->setTime(8, 0));
    }

    private function tokenFor(string $role): string
    {
        return $this->postJson('/api/v1/login', [
            'email' => "$role.lab8@example.test", 'password' => 'acceso-ficticio-de-pruebas',
        ])->assertOk()->json('token');
    }

    private function booking(): array
    {
        return [
            'barber_id' => User::where('role', 'barbero')->sole()->id,
            'service_id' => Service::where('name', 'Corte Laboratorio 8')->sole()->id,
            'client_name' => 'Cliente académico', 'client_phone' => '3000000000',
            'appointment_date' => '2026-12-03', 'appointment_time' => '10:00',
        ];
    }

    public function test_hu01_consulta_catalogo_y_horarios(): void
    {
        $data = $this->booking();
        $this->withToken($this->tokenFor('barbero'))->getJson('/api/v1/catalogo')
            ->assertOk()->assertJsonPath('services.0.name', 'Corte Laboratorio 8')->assertJsonCount(1, 'barbers');
        $this->getJson('/api/v1/horarios?'.http_build_query(['barber_id' => $data['barber_id'], 'service_id' => $data['service_id'], 'date' => $data['appointment_date']]))
            ->assertOk()->assertJsonFragment(['10:00']);
    }

    public function test_hu02_crea_cita_valida_y_rechaza_duplicada(): void
    {
        $this->withToken($this->tokenFor('barbero'));
        $this->postJson('/api/v1/citas', [])->assertUnprocessable();
        $this->postJson('/api/v1/citas', $this->booking())->assertCreated();
        $this->assertDatabaseHas('appointments', ['client_name' => 'Cliente académico', 'status' => 'pendiente']);
        $this->postJson('/api/v1/citas', $this->booking())->assertUnprocessable()->assertJsonValidationErrors('appointment_time');
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_hu03_consulta_agenda_y_403_para_barbero(): void
    {
        $this->withToken($this->tokenFor('barbero'))->postJson('/api/v1/citas', $this->booking())->assertCreated();
        $this->getJson('/api/v1/citas')->assertOk()->assertJsonPath('data.0.client_name', 'Cliente académico');
        $this->getJson('/api/v1/admin/agenda')->assertForbidden();
        $this->withToken($this->tokenFor('admin'))->getJson('/api/v1/admin/agenda')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_autenticacion_invalida_y_rutas_protegidas(): void
    {
        $this->getJson('/api/v1/citas')->assertUnauthorized();
        $this->postJson('/api/v1/login', ['email' => 'admin.lab8@example.test', 'password' => 'erronea'])->assertUnauthorized();
        $this->postJson('/api/v1/login', ['email' => 'admin.lab8@example.test', 'password' => 'acceso-ficticio-de-pruebas'])->assertOk()->assertJsonPath('user.role', 'admin');
    }
}
