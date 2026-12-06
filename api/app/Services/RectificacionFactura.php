<?php

namespace App\Services;

use App\Models\Factura;
use App\Models\FacturaEvento;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RectificacionFactura
{
    /**
     * Crea un borrador de factura rectificativa (serie R) sobre $original.
     *
     * $datos trae los valores CORRECTOS que debería tener la factura:
     * subtotal, iva_porcentaje, irpf_porcentaje, concepto,
     * metodo_rectificacion, motivo_codigo y motivo_texto.
     *
     * La rectificativa guarda la DIFERENCIA entre esos valores correctos
     * y los que valian hast ahora.
     */

    public function crearBorrador(Factura $original, array $datos, ?int $userId): Factura
    {
        // 1. Importes correctos, calculados igual que en una factura normal
        $subtotalCorrecto = (float) $datos['subtotal'];
        $ivaCorrecto = round($subtotalCorrecto * $datos['iva_porcentaje'] / 100, 2);
        $irpfCorrecto = round($subtotalCorrecto * $datos['irpf_porcentaje'] / 100, 2);
        $totalCorrecto = round($subtotalCorrecto + $ivaCorrecto - $irpfCorrecto, 2);

        // 2. Importes que valían hasta ahora
        $anteriores = $original->importesCorrectos();

        // dump([
        //     'subtotalCorrecto' => $subtotalCorrecto,
        //     'ivaCorrecto' => $ivaCorrecto,
        //     'irpfCorrecto' => $irpfCorrecto,
        //     'totalCorrecto' => $totalCorrecto,
        //     'anteriores' => $anteriores,
        // ]);


        return DB::transaction(function () use (
            $original,
            $datos,
            $userId,
            $subtotalCorrecto,
            $ivaCorrecto,
            $irpfCorrecto,
            $totalCorrecto,
            $anteriores
        ) {
            // 3 y 4. Borrador R que guarda la diferencia
            $rectificativa = Factura::create([
                'cliente_id' => $original->cliente_id,
                'serie' => 'R',
                'situacion' => Factura::SITUACION_BORRADOR,
                'rectifica_a_id' => $original->id,
                'metodo_rectificacion' => $datos['metodo_rectificacion'],
                'motivo_codigo' => $datos['motivo_codigo'],
                'motivo_texto' => $datos['motivo_texto'] ?? null,
                'concepto' => $datos['concepto'],
                'iva_porcentaje' => $datos['iva_porcentaje'],
                'irpf_porcentaje' => $datos['irpf_porcentaje'],
                'subtotal' => round($subtotalCorrecto - $anteriores['subtotal'], 2),
                'iva_monto' => round($ivaCorrecto - $anteriores['iva_monto'], 2),
                'irpf_monto' => round($irpfCorrecto - $anteriores['irpf_monto'], 2),
                'monto' => round($totalCorrecto - $anteriores['monto'], 2),
                'estado' => 'pendiente',
                'fecha_emision' => Carbon::now('Europe/Madrid')->toDateString(),

            ]);

            // 5. Historial
            FacturaEvento::create([
                'factura_id' => $rectificativa->id,
                'user_id' => $userId,
                'tipo' => 'borrador_creado',
                'detalle' => ['rectifica_a' => $original->codigo]
            ]);

            return $rectificativa;
        });
    }
}
