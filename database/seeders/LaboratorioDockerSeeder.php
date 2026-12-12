<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class LaboratorioDockerSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('app.lab8_password');

        if (! app()->environment('local') || ! is_string($password) || $password === '') {
            throw new \RuntimeException('Los datos ficticios requieren APP_ENV=local y LAB8_PASSWORD.');
        }

        User::query()->firstOrCreate(
            ['email' => 'barbero.lab8@example.test'],
            [
                'name' => 'Barbero Laboratorio 8',
                'password' => $password,
                'role' => 'barbero',
                'attention_mode' => 'citas',
                'active' => true,
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'admin.lab8@example.test'],
            [
                'name' => 'Administrador académico',
                'password' => $password,
                'role' => 'admin',
                'attention_mode' => 'citas',
                'active' => true,
            ],
        );

        Service::query()->firstOrCreate(
            ['name' => 'Corte Laboratorio 8'],
            [
                'category' => 'corte',
                'price' => 25000,
                'duration_minutes' => 30,
                'active' => true,
            ],
        );
    }
}
