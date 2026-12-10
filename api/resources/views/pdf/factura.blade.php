<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Factura {{ $codigo_factura }}</title>
    <link rel="stylesheet" href="{{ resource_path('css/factura-pdf.css') }}">
</head>

<body class="{{ $factura->rectifica_a_id ? 'rectificativa' : '' }}">

    {{-- ── CABECERA ── --}}
    <table class="header-table">
        <tr>
            <td class="header-logo">
                <x-application-logo />
            </td>
            <td class="header-emisor">
                <div class="titulo-factura">FACTURA</div>
                @if ($factura->rectifica_a_id)
                    <div class="subtitulo-rectificativa">RECTIFICATIVA</div>
                @endif
                <hr class="linea-roja">
                <div class="emisor-datos">
                    <strong>Guillermo Carlos González Fernández</strong><br>
                    N.I.F: 09439818C<br>
                    C/ Francisco Eiriz 20, 1º Dcha<br>
                    33212 Gijón
                </div>
            </td>
        </tr>
    </table>

    {{-- ── CLIENTE + INFO ── --}}
    <table class="bloque-medio">
        <tr>
            <td class="col-cliente">
                <span class="seccion-titulo">DATOS CLIENTE</span>
                <hr class="linea-roja linea-corta">
                <strong>{{ $cliente->nombre }}</strong><br>
                @if ($cliente->nif_cif)
                    {{ $cliente->nif_cif }}<br>
                @endif
                @if ($cliente->direccion)
                    {!! nl2br(e($cliente->direccion)) !!}
                    <br>
                    {{ $cliente->codigo_postal }} - {{ $cliente->localidad }}<br>
                    {{ $cliente->provincia }}
                @endif
            </td>
            <td class="col-factura-info">
                <table class="info-tabla">
                    <tr>
                        <td class="label">Nº Factura:</td>
                        <td>{{ $codigo_factura }}</td>
                    </tr>
                    <tr>
                        <td class="label">Fecha:</td>
                        <td>{{ $fecha }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    {{-- FACTURA RECTIFICADA --}}
    @if ($factura->rectifica_a_id)
        <div class="descripcion-box">
            <span class="seccion-titulo">FACTURA RECTIFICADA</span>
            <hr class="linea-roja">
            <p>
                Rectifica la factura {{ $factura->rectificada->codigo }} de fecha
                {{ \Carbon\Carbon::parse($factura->rectificada->fecha_emision)->format('d/m/Y') }}
                <br>
                Motivo: {{ \App\Models\Factura::MOTIVOS[$factura->motivo_codigo] }}
                {{ $factura->motivo_texto }}
                <br>
                Rectificación
                @if ($factura->metodo_rectificacion === \App\Models\Factura::METODO_SUSTITUCION)
                    por sustitución.
                @else
                    por diferencias.
                @endif
            </p>

        </div>

    @endif


    {{-- ── DESCRIPCIÓN ── --}}
    <div class="descripcion-box">
        <span class="seccion-titulo">DESCRIPCIÓN</span>
        <hr class="linea-roja">
        <p>
            {{ $factura->concepto }}
            @if ($factura->fecha_evento)
                ({{ \Carbon\Carbon::parse($factura->fecha_evento)->format('d/m/Y') }})
            @endif
        </p>
    </div>

    {{-- IMPORTES CORRECTOS: sólo sustitución --}}

    @if ($factura->rectifica_a_id && $factura->metodo_rectificacion === \App\Models\Factura::METODO_SUSTITUCION)
        @php
            $correctos = $factura->importesCorrectos();
        @endphp

        <span class="seccion-titulo">IMPORTES CORRECTOS</span>
        <table class="tabla-importes">
            <tr>
                <td class="td-concepto">BASE IMPONIBLE</td>
                <td class="td-porcentaje"></td>
                <td class="td-valor">{{ number_format($correctos['subtotal'], 2) }} €</td>
            </tr>
            <tr>
                <td class="td-concepto">IVA</td>
                <td class="td-porcentaje">{{ number_format($factura->iva_porcentaje, 0) }}%</td>
                <td class="td-valor">{{ number_format($correctos['iva_monto'], 2) }} €</td>
            </tr>
            <tr>
                <td class="td-concepto">IRPF</td>
                <td class="td-porcentaje">{{ number_format($factura->irpf_porcentaje, 0) }}%</td>
                <td class="td-valor">{{ number_format(-$correctos['irpf_monto'], 2) }} €</td>
            </tr>
            <tr class="fila-total">
                <td class="td-concepto">IMPORTE TOTAL</td>
                <td class="td-porcentaje"></td>
                <td class="td-valor">{{ number_format($correctos['monto'], 2) }} €</td>
            </tr>
        </table>
    @endif
    @if ($factura->rectifica_a_id)
        <span class="seccion-titulo">DIFERENCIA CON LA FACTURA RECTIFICADA</span>
    @endif

    {{-- ── IMPORTES ── --}}
    <table class="tabla-importes">
        @if ($factura->iva_monto != 0 || $factura->irpf_monto != 0)
            <tr>
                <td class="td-concepto">BASE IMPONIBLE</td>
                <td class="td-porcentaje"></td>
                <td class="td-valor">{{ number_format($factura->subtotal, 2) }} €</td>
            </tr>
            @if ($factura->iva_monto != 0)
                <tr>
                    <td class="td-concepto">IVA</td>
                    <td class="td-porcentaje">{{ number_format($factura->iva_porcentaje, 0) }}%</td>
                    <td class="td-valor">{{ number_format($factura->iva_monto, 2) }} €</td>
                </tr>
            @endif
            @if ($factura->irpf_monto != 0)
                <tr>
                    <td class="td-concepto">IRPF</td>
                    <td class="td-porcentaje">{{ number_format($factura->irpf_porcentaje, 0) }}%</td>
                    <td class="td-valor">{{ number_format(-$factura->irpf_monto, 2) }} €</td>
                </tr>
            @endif
        @endif
        <tr class="fila-total">
            <td class="td-concepto">IMPORTE TOTAL</td>
            <td class="td-porcentaje">
                @if ($factura->iva_porcentaje > 0)
                    <small>(B.I. + IVA - IRPF)</small>
                @endif
            </td>
            <td class="td-valor">{{ number_format($factura->monto, 2) }} €</td>
        </tr>
    </table>

    {{-- ── FOOTER ── --}}
    {{-- En una anulación el importe correcto es 0: no hay nada que ingresar --}}
    @if ($factura->importesCorrectos()['monto'] > 0)
        <div class="footer-iban">
            <hr class="linea-roja">
            <div class="iban-titulo">Nº CUENTA PARA EL INGRESO</div>
            <div class="iban-numero">ES83 2100 5700 0502 0015 7257</div>
        </div>
    @endif

</body>

</html>
