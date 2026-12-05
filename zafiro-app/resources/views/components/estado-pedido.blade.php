@props([
    'estado' => 'pendiente',
    'etiqueta' => null,
])

@php
    $estados = [
        'pendiente' => ['clase' => 'pendiente', 'texto' => 'Pendiente'],
        'en_armado' => ['clase' => 'armado', 'texto' => 'En armado'],
        'listo' => ['clase' => 'listo', 'texto' => 'Listo para entregar'],
        'listo_para_entregar' => ['clase' => 'listo', 'texto' => 'Listo para entregar'],
        'pagado' => ['clase' => 'pagado', 'texto' => 'Pagado'],
        'en_ruta' => ['clase' => 'en-ruta', 'texto' => 'En ruta'],
        'entregado' => ['clase' => 'entregado', 'texto' => 'Entregado'],
        'reponer' => ['clase' => 'reponer', 'texto' => 'Reponer'],
        'cancelado' => ['clase' => 'cancelado', 'texto' => 'Cancelado'],
    ];

    $clave = str_replace(' ', '_', strtolower((string) $estado));
    $estadoNormalizado = $estados[$clave] ?? ['clase' => 'pendiente', 'texto' => ucfirst(str_replace('_', ' ', (string) $estado))];
@endphp

<span {{ $attributes->merge(['class' => "zf-badge-estado zf-badge-estado--{$estadoNormalizado['clase']}"]) }}>
    {{ $etiqueta ?? $estadoNormalizado['texto'] }}
</span>
