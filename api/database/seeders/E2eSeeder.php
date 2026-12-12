<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Database\Seeder;

class E2eSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::factory()->create([
            'email' => 'e2e@example.com'
        ]);
        Cliente::factory()->create([
            'nombre' => 'Sala de Pruebas',
            'tipo' => 'bolo',
            'telefono' => '600000000',
        ]);

        Cliente::factory()->create([
            'nombre' => 'Alumna Activa',
            'cuota_mensual' => 60
        ]);

        Cliente::factory()->create([
            'nombre' => 'Alumno Inactivo',
            'activo' => false
        ]);
    }
}
