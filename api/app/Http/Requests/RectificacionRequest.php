<?php

namespace App\Http\Requests;

use App\Models\Factura;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RectificacionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }


    public function rules(): array
    {
        return [
            // valores CORRECTOS  que debe tener la factura (0 vale: es una anulación)
            'subtotal' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'iva_porcentaje' => ['required', 'numeric', 'min:0', 'max:100'],
            'irpf_porcentaje' => ['required', 'numeric', 'min:0', 'max:100'],
            'concepto' => ['required', 'string', 'max:500'],

            // Cómo se presenta la rectificación en el PDF
            'metodo_rectificacion' => ['required', Rule::in([Factura::METODO_SUSTITUCION, Factura::METODO_DIFERENCIAS])],

            // Por qué se rectifica
            'motivo_codigo' => ['required', Rule::in(array_keys(Factura::MOTIVOS))],
            'motivo_texto' => ['required_if:motivo_codigo,otro', 'nullable', 'string', 'max:255']
        ];
    }
}
