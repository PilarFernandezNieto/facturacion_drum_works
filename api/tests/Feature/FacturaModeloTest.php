<?php

namespace Tests\Feature;

use App\Models\Factura;
use App\Models\FacturaEvento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class FacturaModeloTest extends TestCase
{
    use RefreshDatabase;

    public function test_factura_nueva_es_emitida_por_defecto_y_tiene_codigo(): void
    {
        $factura = Factura::factory()
            ->create(['serie' => 'B', 'numero' => 7, 'fecha_emision' => '2026-03-10'])
            ->fresh();

        $this->assertSame('emitida', $factura->situacion);
        $this->assertSame('007B/2026', $factura->codigo);
        $this->assertSame(2026, (int) $factura->anio);
    }

    public function test_codigo_es_null_si_no_hay_numero(): void
    {
        $borrador = new Factura(['numero' => null, 'serie' => 'C', 'fecha_emision' => '2026-03-10']);

        $this->assertNull($borrador->codigo);
    }

    public function test_relaciones_entre_original_y_rectificativa(): void
    {
        $original = Factura::factory()->create(['serie' => 'B', 'numero' => 1]);
        $rectificativa = Factura::factory()->create([
            'serie'          => 'R',
            'numero'         => 1,
            'rectifica_a_id' => $original->id,
        ]);

        $this->assertTrue($original->rectificativas->contains($rectificativa));
        $this->assertTrue($rectificativa->rectificada->is($original));
    }

    public function test_importes_correctos_suman_las_diferencias_de_la_cadena(): void
    {
        // Factura original: base 100, IVA 10, IRPF 15, total 98
        $original = Factura::factory()->create([
            'serie' => 'B',
            'numero' => 1,
            'fecha_emision' => '2026-03-10',
            'subtotal' => 100,
            'iva_monto' => 10,
            'irpf_monto' => 15,
            'monto' => 95

        ]);
        // Primera recttificativa: baja la base a 80. Guarda solo la diferencia
        $r1 = Factura::factory()->create([
            'serie' => 'R',
            'numero' => 1,
            'fecha_emision' => '2026-04-10',
            'rectifica_a_id' => $original->id,
            'subtotal' => -20,
            'iva_monto' => -2,
            'irpf_monto' => -3,
            'monto' => -19

        ]);
        // Segunda rectificativa: corrige a la primera y sube la base a 85.
        $r2 = Factura::factory()->create([
            'serie'          => 'R',
            'numero'         => 2,
            'fecha_emision'  => '2026-05-10',
            'rectifica_a_id' => $r1->id,
            'subtotal'       => 5,
            'iva_monto'      => 0.5,
            'irpf_monto'     => 0.75,
            'monto'          => 4.75,
        ]);
        $this->assertEquals(
            ['subtotal' => 100, 'iva_monto' => 10, 'irpf_monto' => 15, 'monto' => 95],
            $original->fresh()->importesCorrectos()
        );
        $this->assertEquals(
            ['subtotal' => 80, 'iva_monto' => 8, 'irpf_monto' => 12, 'monto' => 76],
            $r1->fresh()->importesCorrectos()
        );

        $this->assertEquals(
            ['subtotal' => 85, 'iva_monto' => 8.5, 'irpf_monto' => 12.75, 'monto' => 80.75],
            $r2->fresh()->importesCorrectos()
        );
    }

    public function test_un_evento_no_se_puede_modificar(): void
    {
        $evento = FacturaEvento::create([
            'factura_id' => Factura::factory()->create()->id,
            'tipo'       => 'prueba',
        ]);

        $this->expectException(LogicException::class);
        $evento->update(['tipo' => 'otro']);
    }

    public function test_un_evento_no_se_puede_eliminar(): void
    {
        $evento = FacturaEvento::create([
            'factura_id' => Factura::factory()->create()->id,
            'tipo'       => 'prueba',
        ]);

        $this->expectException(LogicException::class);
        $evento->delete();
    }
}
