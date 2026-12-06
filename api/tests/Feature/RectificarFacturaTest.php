<?php

namespace Tests\Feature;

use App\Models\Factura;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RectificarFacturaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * valores CORRECTOS para rectificar: cada test cambia solo lo que necesita
     */
    private function datosValidos(array $cambios = []): array
    {
        return array_merge([

            'subtotal' => 80,
            'iva_porcentaje' => 10,
            'irpf_porcentaje' => 15,
            'concepto' => 'Concierto (importe corregido)',
            'metodo_rectificacion' => Factura::METODO_SUSTITUCION,
            'motivo_codigo' => 'importe',
            'motivo_texto' => 'Se acoradoron 80€ y no 100€'
        ], $cambios);
    }

    /** Factura B emitida: base 100, IVA 10%, IRPF 15%, total 95 */
    private function facturaEmitida(array $cambios = []): Factura
    {
        return Factura::factory()->create(array_merge([
            'serie' => 'B',
            'numero' => 1,
            'situacion' => Factura::SITUACION_EMITIDA,
            'fecha_emision' => '2026-03-10',
            'subtotal' => 100,
            'iva_porcentaje' => 10,
            'iva_monto' => 10,
            'irpf_porcentaje' => 15,
            'irpf_monto' => 15,
            'monto' => 95
        ], $cambios));
    }

    public function test_un_invitado_no_puede_rectificar_una_factura(): void
    {
        // Preparar
        $factura = $this->facturaEmitida();

        // Actuar
        $response = $this->postJson("/api/facturas/{$factura->id}/rectificar", $this->datosValidos());

        // Comprobar
        $response->assertUnauthorized(); // 401
        $this->assertDatabaseCount('facturas', 1);
    }

    public function test_se_crea_un_borrador_rectificativo_de_una_factura_emitida(): void
    {
        // Preparar
        Sanctum::actingAs(User::factory()->create());
        $factura = $this->facturaEmitida();

        // Actuar
        $response = $this->postJson("/api/facturas/{$factura->id}/rectificar", $this->datosValidos());



        // Comprobar
        $response->assertCreated();
        $response->dump();
        $response->assertJsonPath('factura.serie', 'R');
        $response->assertJsonPath('factura.situacion', Factura::SITUACION_BORRADOR);

        $this->assertDatabaseCount('facturas', 2);
        $this->assertDatabaseHas('facturas', [
            'serie' => 'R',
            'situacion' => Factura::SITUACION_BORRADOR,
            'rectifica_a_id' => $factura->id,
            'cliente_id' => $factura->cliente_id,
            'monto' => -19
        ]);

        // La original no cambia hasta que se emita la rectificativa
        $this->assertSame(Factura::SITUACION_EMITIDA, $factura->fresh()->situacion);
    }

    public function test_no_se_puede_rectificar_un_borrador(): void
    {
        // Preparar
        Sanctum::actingAs(User::factory()->create());
        $borrador = $this->facturaEmitida([
            'numero' => null,
            'situacion' => Factura::SITUACION_BORRADOR
        ]);

        // Actuar
        $response = $this->postJson("/api/facturas/{$borrador->id}/rectificar", $this->datosValidos());

        // Comprobar
        $response->assertConflict(); // 409
        $this->assertDatabaseCount('facturas', 1);
    }

    public function test_no_se_puede_rectificar_una_factura_que_ya_tiene_un_borrador_pendiente(): void
    {
        // Preparar
        Sanctum::actingAs(User::factory()->create());
        $factura = $this->facturaEmitida();
        Factura::factory()->create([
            'serie'          => 'R',
            'numero'         => null,
            'situacion'      => Factura::SITUACION_BORRADOR,
            'fecha_emision'  => '2026-03-11',
            'rectifica_a_id' => $factura->id,
            'cliente_id'     => $factura->cliente_id,
        ]);

        // Actuar
        $response = $this->postJson("/api/facturas/{$factura->id}/rectificar", $this->datosValidos());

        // Comprobar
        $response->assertConflict();
        $this->assertDatabaseCount('facturas', 2);
    }
}
