<?php

namespace Tests\Feature;

use App\Models\Factura;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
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

    /** Borrador R de $original, que guarda una diferencia de -19 */
    private function borradorRectificativo(Factura $original): Factura
    {
        return Factura::factory()->create([
            'serie' => 'R',
            'numero' => null,
            'situacion' => Factura::SITUACION_BORRADOR,
            'fecha_emision' => '2026-03-11',
            'rectifica_a_id' => $original->id,
            'cliente_id' => $original->cliente_id,
            'subtotal' => -20,
            'monto' => -19
        ]);
    }

    /** Casos que la validación debe rechazar: [campo, valor] */

    public static function datosNoValidos(): array
    {
        return [
            'subtotal vacío' => ['subtotal', ''],
            'subtotal no numérico' => ['subtotal', 'abc'],
            'subtotal negativo' => ['subtotal', -1],
            'subtotal mayor del máximo' => ['subtotal', 1000000],
            'IVA mayor de 100' => ['iva_porcentaje', 101],
            'IRPF negativo' => ['irpf_porcentaje', -1],
            'concepto vacío' => ['concepto', ''],
            'concepto de 501 caracteres' => ['concepto', str_repeat('a', 501)],
            'método vacío' => ['metodo_rectificacion', ''],
            'método inventado' => ['metodo_rectificacion', 'inventado'],
            'motivo vacío' => ['motivo_codigo', ''],
            'motivo inventado' => ['motivo_codigo', 'inventado'],
            'texto del motivo de 256 caracteres' => ['motivo_texto', str_repeat('a', 256)]
        ];
    }

    /** Valores límite que SÍ se deben aceptar */
    public static function valoresLimiteValidos(): array
    {
        return [
            'subototal 0 (anulación)' => ['subtotal', 0],
            'subtotal máximo' => ['subtotal', 99999.99],
            'IVA 0' => ['iva_porcentaje', 0],
            'IVA 100' => ['iva_porcentaje', 100],
            'IRPF 0' => ['irpf_porcentaje', 0],
            'concepto de 500 caracteres' => ['concepto', str_repeat('a', 500)],
            'texto del motivo de 255 caracteres' => ['motivo_texto', str_repeat('a', 255)],
            'método diferencias' => ['metodo_rectificacion', Factura::METODO_DIFERENCIAS]
        ];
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

    public function test_no_se_puede_rectificar_una_factura_ya_rectificada(): void
    {
        //Preparar
        Sanctum::actingAs(User::factory()->create());
        $factura = $this->facturaEmitida(['situacion' => Factura::SITUACION_RECTIFICADA]);

        // Actuar
        $response = $this->postJson("/api/facturas/{$factura->id}/rectificar", $this->datosValidos());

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

    #[DataProvider('datosNoValidos')]
    public function test_no_se_crea_la_rectificativa_con_datos_no_validos(string $campo, mixed $valor): void
    {

        // Preparar
        Sanctum::actingAs(User::factory()->create());
        $factura = $this->facturaEmitida();

        // Actuar
        $response = $this->postJson("/api/facturas/{$factura->id}/rectificar", $this->datosValidos([$campo => $valor]));

        // Comprobar
        $response->assertUnprocessable(); // 422


        $response->assertOnlyJsonValidationErrors($campo);
        $this->assertDatabaseCount('facturas', 1);
    }

    #[DataProvider('valoresLimiteValidos')]
    public function test_se_acepta_la_rectificativa_con_valores_limite(string $campo, mixed $valor): void
    {

        // Preparar
        Sanctum::actingAs(User::factory()->create());
        $factura = $this->facturaEmitida();

        // Actuar
        $response = $this->postJson("/api/facturas/{$factura->id}/rectificar", $this->datosValidos([$campo => $valor]));

        //Comprobar
        $response->assertCreated(); // 201
        $this->assertDatabaseCount('facturas', 2);
    }

    public function test_el_motivo_otro_exige_un_texto_explicativo(): void
    {

        // Preparar
        Sanctum::actingAs(User::factory()->create());
        $factura = $this->facturaEmitida();

        // Actuar
        $response = $this->postJson("/api/facturas/{$factura->id}/rectificar", $this->datosValidos(['motivo_codigo' => 'otro', 'motivo_texto' => '']));

        // Comprobar
        $response->assertUnprocessable(); //422
        $response->assertJsonValidationErrors('motivo_texto');
        $this->assertDatabaseCount('facturas', 1);
    }

    public function test_el_texto_del_motivo_es_opcional_si_el_motivo_no_es_otro(): void
    {
        //Preparar
        Sanctum::actingAs(User::factory()->create());
        $factura = $this->facturaEmitida();

        // Actuar
        $response = $this->postJson("/api/facturas/{$factura->id}/rectificar", $this->datosValidos(['motivo_codigo' => 'importe', 'motivo_texto' => null]));

        // Comprobar
        $response->assertCreated(); // 201
        $this->assertDatabaseCount('facturas', 2);
    }

    public function test_no_se_puede_editar_un_borrador_rectificativo(): void
    {
        // Preparar
        Sanctum::actingAs(User::factory()->create());
        $original = $this->facturaEmitida();
        $borrador = $this->borradorRectificativo($original);

        // Actuar
        $response = $this->putJson("/api/facturas/{$borrador->id}", [
            'cliente_id' => $original->cliente_id,
            'subtotal' => 80,
            'iva_porcentaje' => 10,
            'irpf_porcentaje' => 15,
            'concepto' => 'Intento de edición',
            'fecha_emision' => '2026-03-12'
        ]);

        // Comprobar
        $response->assertConflict(); // 409
        $this->assertDatabaseHas('facturas', ['id' => $borrador->id, 'monto' => -19]);
    }

    public function test_borrar_un_borrador_rectificativo_permite_volver_a_rectificar(): void
    {
        // Preparar
        Sanctum::actingAs(User::factory()->create());
        $original = $this->facturaEmitida();
        $borrador = $this->borradorRectificativo($original);

        // Actuar
        $borrado = $this->deleteJson("/api/facturas/{$borrador->id}");
        $nuevo = $this->postJson("/api/facturas/{$original->id}/rectificar", $this->datosValidos());


        // Comprobar
        $borrado->assertOk(); // 200
        $nuevo->assertCreated(); // 201
        $this->assertDatabaseCount('facturas', 3);
    }
}
