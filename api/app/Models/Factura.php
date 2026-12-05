<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Factura extends Model
{
    use HasFactory;

    public const SITUACION_BORRADOR = 'borrador';
    public const SITUACION_EMITIDA = 'emitida';
    public const SITUACION_RECTIFICADA = 'rectificada';
    public const METODO_SUSTITUCION = 'sustitucion';
    public const METODO_DIFERENCIAS =  'diferencias';

    public const MOTIVOS = [
        'datos_cliente' => 'Error en los datos del cliente.',
        'importe' => 'Error en el importe.',
        'concepto' => 'Error en el concepto.',
        'anulacion' => 'Anulación de la factura.',
        'otro' => 'Otro motivo.'
    ];


    protected $fillable = [
        'cliente_id',
        'serie',
        'numero',
        'subtotal',
        'iva_porcentaje',
        'iva_monto',
        'irpf_porcentaje',
        'irpf_monto',
        'monto', // Usaremos este campo para el TOTAL final
        'concepto',
        'fecha_evento',
        'estado',
        'fecha_emision',
        'borrado',
        'situacion',
        'emitida_at',
        'emitida_por',
        'rectifica_a_id',
        'metodo_rectificacion',
        'motivo_codigo',
        'motivo_texto',
        'cliente_snapshot',
        'pdf_path',
        'pdf_sha256'
    ];

    protected $appends = ['codigo'];
    protected $hidden = ['pdf_path'];

    protected $casts = ['numero' => 'integer', 'emitida_at' => 'datetime', 'cliente_snapshot' => 'array'];

    /**
     * Excluye por defecto las facturas marcadas como borradas (soft delete).
     */
    protected static function booted()
    {
        static::addGlobalScope('noBorradas', function ($builder) {
            $builder->where('borrado', false);
        });
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function emitidaPor()
    {
        return $this->belongsTo(User::class, 'emitida_por');
    }

    /** Factura original a la que rectifica esta (si es una rectificativa) */
    public function rectificada()
    {
        return $this->belongsTo(Factura::class, 'rectifica_a_id');
    }

    /** Rectificativas emitidas sobre esta factura */
    public function rectificativas()
    {
        return $this->hasMany(Factura::class, 'rectifica_a_id');
    }

    public function eventos()
    {
        return $this->hasMany(FacturaEvento::class)->orderBy('id');
    }

    /**
     * Devuelve el código de factura formateado: XXX[C|B]/YYYY
     */
    public function getCodigoAttribute()
    {
        if ($this->numero === null) {
            return null;
        }
        $anio = \Carbon\Carbon::parse($this->fecha_emision)->year;
        $numStr = str_pad($this->numero, 3, '0', STR_PAD_LEFT);
        return $numStr . $this->serie . '/' . $anio;
    }

    /**
     * Devuelve dos importes que valen de verdad para esta factura.
     * - Factura normal: sus propios importes
     * - Rectificativa: los importes correctos de la factura que se corrige, más la diferencia que guarda esta.
     */

    public function importesCorrectos(): array
    {
        // Caso 1. No rectifica a nadie. Sus importes ya son los correctos
        if ($this->rectifica_a_id === null) {
            return [
                'subtotal' => (float) $this->subtotal,
                'iva_monto' => (float) $this->iva_monto,
                'irpf_monto' => (float) $this->irpf_monto,
                'monto' => (float) $this->monto
            ];
        }

        // Caso 2. es una rectificativa.
        // Pide los importes correctos de la factura que corrige...
        $anteriores = $this->rectificada->importesCorrectos();

        // ... y les suma la diferencia que guarda esta
        return [
            'subtotal' => round($anteriores['subtotal'] + $this->subtotal, 2),
            'iva_monto' => round($anteriores['iva_monto'] + $this->iva_monto, 2),
            'irpf_monto' => round($anteriores['irpf_monto'] + $this->irpf_monto, 2),
            'monto' => round($anteriores['monto'] + $this->monto, 2)
        ];
    }
}
