<?php

namespace Tests\Feature;

use App\Models\Factura;
use App\Models\FacturaEvento;
use App\Services\EmisionFactura;
use App\Services\RectificacionFactura;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RectificacionFacturaTest extends TestCase
{
    use RefreshDatabase;

    /** Factura B emitida: base 100, IVA 10%, IRPF 15%, total 95  */

    private function facturaEmitida(): Factura
    {
        return Factura::factory()->create([
            'serie'           => 'B',
            'numero'          => 1,
            'fecha_emision'   => '2026-03-10',
            'subtotal'        => 100,
            'iva_porcentaje'  => 10,
            'iva_monto'       => 10,
            'irpf_porcentaje' => 15,
            'irpf_monto'      => 15,
            'monto'           => 95,
        ]);
    }

    private function rectificacion(): RectificacionFactura
    {
        return app(RectificacionFactura::class);
    }

    public function test_crea_un_borrador_r_que_guarda_la_diferencia(): void
    {
        $original = $this->facturaEmitida();


        $r = $this->rectificacion()->crearBorrador($original, [
            'subtotal'             => 80,
            'iva_porcentaje'       => 10,
            'irpf_porcentaje'      => 15,
            'concepto'             => 'Concierto (importe corregido)',
            'metodo_rectificacion' => Factura::METODO_SUSTITUCION,
            'motivo_codigo'        => 'importe',
            'motivo_texto'         => 'Se acordaron 80 € y no 100 €',
        ], null)->fresh();

        // Es un borrador R, sin número, del mismo cliente y enlazado a la original
        $this->assertSame('R', $r->serie);
        $this->assertSame(Factura::SITUACION_BORRADOR, $r->situacion);
        $this->assertNull($r->numero);
        $this->assertSame($original->cliente_id, $r->cliente_id);
        $this->assertSame($original->id, $r->rectifica_a_id);

        // Guarda la diferencia: 80 - 100 = -20, y así con el resto
        $this->assertEquals(-20, (float) $r->subtotal);
        $this->assertEquals(-2, (float) $r->iva_monto);
        $this->assertEquals(-3, (float) $r->irpf_monto);
        $this->assertEquals(-19, (float) $r->monto);

        // La original no cambia todavía
        $this->assertSame(Factura::SITUACION_EMITIDA, $original->fresh()->situacion);

        // Queda anotado en el historial
        $this->assertSame(
            1,
            FacturaEvento::where('factura_id', $r->id)->where('tipo', 'borrador_creado')->count()
        );
    }
    public function test_anular_deja_los_importes_correctos_a_cero(): void
    {
        $original = $this->facturaEmitida();

        $r = $this->rectificacion()->crearBorrador($original, [
            'subtotal'             => 0,
            'iva_porcentaje'       => 10,
            'irpf_porcentaje'      => 15,
            'concepto'             => 'Anulación de la factura 001B/2026',
            'metodo_rectificacion' => Factura::METODO_DIFERENCIAS,
            'motivo_codigo'        => 'anulacion',
            // Sin motivo_texto: es opcional
        ], null)->fresh();

        $this->assertEquals(-95, (float) $r->monto);
        $this->assertEquals(
            ['subtotal' => 0, 'iva_monto' => 0, 'irpf_monto' => 0, 'monto' => 0],
            $r->importesCorrectos()
        );
        $this->assertNull($r->motivo_texto);
    }

    public function test_al_emitir_la_rectificativa_la_original_pasa_a_rectificada(): void
    {
        // Preparar
        $this->travelTo(Carbon::parse('2026-04-10', 'Europe/Madrid'));
        $original = $this->facturaEmitida();


        $borrador = $this->rectificacion()->crearBorrador($original, [

            'subtotal' => 80,
            'iva_porcentaje' => 10,
            'irpf_porcentaje' => 15,
            'concepto' => 'Concierto (importe corregido)',
            'metodo_rectificacion' => Factura::METODO_SUSTITUCION,
            'motivo_codigo' => 'importe',
        ], null);

        // Actuar
        $rectificativa = app(EmisionFactura::class)->emitir($borrador, null)->fresh();

        // Comprobar
        $this->assertSame('001R/2026', $rectificativa->codigo);
        $this->assertSame(Factura::SITUACION_RECTIFICADA, $original->fresh()->situacion);
        $this->assertSame(1, FacturaEvento::where('factura_id', $original->id)->where('tipo', 'rectificada')->count());
    }

    public function test_el_pdf_de_una_rectificativa_dice_que_factura_corrige_y_por_que(): void
    {
        // Preparar
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-04-10 10:00', 'Europe/Madrid'));
        $original = $this->facturaEmitida();

        $borrador = $this->rectificacion()->crearBorrador($original, [

            'subtotal' => 80,
            'iva_porcentaje' => 10,
            'irpf_porcentaje' => 15,
            'concepto' => 'Concierto (importe corregido)',
            'metodo_rectificacion' => Factura::METODO_SUSTITUCION,
            'motivo_codigo' => 'importe',
            'motivo_texto' => 'Se acordaron 80€ y no 100€.'

        ], null);

        // Actuar: emite la factura y guarda el PDF
        $r = app(EmisionFactura::class)->asegurarPdf($borrador, null);

        $html = view('pdf.factura', [
            'fecha' => '10/04/2026',
            'factura' => $r,
            'cliente' => (object) $r->cliente_snapshot,
            'codigo_factura' => $r->codigo
        ])->render();

        // Comprobar
        Storage::disk('local')->assertExists($r->pdf_path);
        $this->assertStringContainsString('RECTIFICATIVA', $html);
        $this->assertStringContainsString('001B/2026', $html);
        $this->assertStringContainsString('10/03/2026', $html);
        $this->assertStringContainsString('Error en el importe', $html);
        $this->assertStringContainsString('-12.00 €', $html);
        $this->assertStringContainsString('3.00 €', $html);
        $this->assertStringContainsString('Se acordaron 80€ y no 100€.', $html);
        $this->assertStringContainsString('por sustitución', $html);
    }
}
