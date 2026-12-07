@php
    $prefijo = substr($factura->numero_factura, 0, 11);
    $rangoDesde = $prefijo . str_pad($cai->rango_inicial, 8, '0', STR_PAD_LEFT);
    $rangoHasta = $prefijo . str_pad($cai->rango_final, 8, '0', STR_PAD_LEFT);
    $lempiras = fn ($monto) => 'L ' . number_format($monto, 2);
    $volver = auth()->user()?->cliente ? route('cuenta.pedidos') : route('facturas.index');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Factura {{ $factura->numero_factura }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="{{ asset('css/factura.css') }}" rel="stylesheet">
    <style>
        @page { size: {{ $tirilla ? '80mm auto' : 'letter' }}; margin: {{ $tirilla ? '4mm' : '14mm' }}; }
    </style>
</head>
<body class="{{ $tirilla ? 'fac-tirilla' : '' }}">
    <nav class="fac-barra">
        <a href="{{ $volver }}">← Volver</a>
        <div>
            @if ($tirilla)
                <a href="{{ route('facturas.mostrar', $factura) }}">Ver tamaño carta</a>
            @else
                <a href="{{ route('facturas.mostrar', [$factura, 'formato' => 'tirilla']) }}">Ver tirilla</a>
            @endif
            <button type="button" class="fac-principal" onclick="window.print()">Imprimir o guardar PDF</button>
        </div>
    </nav>

    <main class="fac-hoja">
        @if ($factura->estado === 'anulada')
            <div class="fac-anulada">ANULADA</div>
        @endif

        <header class="fac-encabezado">
            <div>
                @if ($empresa->logo)
                    <img src="{{ asset('storage/' . $empresa->logo) }}" alt="{{ $empresa->nombre_comercial }}" style="height: 56px; margin-bottom: 0.5rem">
                @endif
                <h1 class="fac-marca">{{ $empresa->nombre_comercial }}</h1>
                <p>{{ $empresa->razon_social }}</p>
                <p>RTN {{ $empresa->rtn }}</p>
                <p>{{ $tienda->nombre }} · {{ $tienda->direccion }}</p>
                <p>Tel. {{ $tienda->telefono }} · {{ $tienda->correo }}</p>
            </div>
            <div class="fac-numero">
                <h2>FACTURA</h2>
                <p class="fac-correlativo">{{ $factura->numero_factura }}</p>
                <p>Fecha: {{ $factura->fecha_emision->format('d/m/Y h:i A') }}</p>
            </div>
        </header>

        <section class="fac-sar">
            <p><strong>CAI:</strong> {{ $cai->cai }}</p>
            <p><strong>Rango autorizado:</strong> {{ $rangoDesde }} al {{ $rangoHasta }}</p>
            <p><strong>Fecha límite de emisión:</strong> {{ $cai->fecha_limite_emision->format('d/m/Y') }}</p>
        </section>

        <section class="fac-cliente">
            <p><strong>Cliente:</strong> {{ $factura->cliente_nombre }}</p>
            <p><strong>RTN:</strong> {{ $factura->cliente_rtn ?? 'Consumidor Final' }}</p>
            <p><strong>Pedido:</strong> {{ $codigoPedido }} · <strong>Pago:</strong> {{ $metodoPago ?? '—' }}</p>
        </section>

        <table class="fac-tabla">
            <thead>
                <tr>
                    <th>Cant.</th>
                    <th>Descripción</th>
                    <th class="fac-num">Precio</th>
                    <th class="fac-num">Desc.</th>
                    <th class="fac-num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($factura->detalles as $detalle)
                    <tr>
                        <td>{{ rtrim(rtrim($detalle->cantidad, '0'), '.') }}</td>
                        <td>{{ $detalle->descripcion }}</td>
                        <td class="fac-num">{{ $lempiras($detalle->precio_unitario) }}</td>
                        <td class="fac-num">{{ $lempiras($detalle->descuento) }}</td>
                        <td class="fac-num">{{ $lempiras($detalle->total_linea) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <section class="fac-totales">
            <p><span>Descuento</span><span>{{ $lempiras($factura->descuento) }}</span></p>
            <p><span>Importe exento</span><span>{{ $lempiras($factura->importe_exento) }}</span></p>
            <p><span>Importe gravado 15%</span><span>{{ $lempiras($factura->importe_gravado_15) }}</span></p>
            <p><span>ISV 15%</span><span>{{ $lempiras($factura->isv_15) }}</span></p>
            <p class="fac-total"><span>Total a pagar</span><span>{{ $lempiras($factura->total) }}</span></p>
        </section>

        <p class="fac-letras">{{ $factura->total_en_letras }}</p>

        @if ($factura->estado === 'anulada')
            <p class="fac-motivo">Anulada el {{ $factura->fecha_anulacion->format('d/m/Y') }}: {{ $factura->motivo_anulacion }}</p>
        @endif

        <footer class="fac-pie">
            <p>Original: Cliente · Copia: Emisor</p>
            <p>La factura es beneficio de todos. Exíjala.</p>
        </footer>
    </main>
</body>
</html>