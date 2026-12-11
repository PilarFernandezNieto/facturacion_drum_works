<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Factura;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListadoFacturasTest extends TestCase
{
    use RefreshDatabase;
    public function test_el_listado_incluye_la_factura_rectificada_y_sus_rectificativas(): void
    {
        // Preparar
        $user = User::factory()->create();
        $cliente = Cliente::factory()->create([
            'tipo' => 'bolo',
            'activo' => false
        ]);

        $original = Factura::factory()->create([
            'cliente_id' => $cliente->id,
            'serie' => 'B',
            'numero' => 1,
            'situacion' => Factura::SITUACION_RECTIFICADA,
            'fecha_emision' => '2026-03-10'
        ]);

        Factura::factory()->create([
            'cliente_id' => $cliente->id,
            'serie' => 'R',
            'numero' => 1,
            'rectifica_a_id' => $original->id,
            'fecha_emision' => '2026-04-10'
        ]);

        // Actuar y comprobar
        $this->actingAs($user);
        $response = $this->getJson("/api/facturas");

        $response->assertOk();
        $response->assertJsonPath('0.rectificada.codigo', '001B/2026');
        $response->assertJsonPath('1.rectificativas.0.codigo', '001R/2026');
    }
}
