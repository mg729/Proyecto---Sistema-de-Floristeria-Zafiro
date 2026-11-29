@props([
    'tipo' => 'info',
    'titulo' => null,
])

@php
    $tiposPermitidos = ['info', 'exito', 'advertencia', 'error'];
    $tipoNormalizado = in_array($tipo, $tiposPermitidos, true) ? $tipo : 'info';
    $claseTipo = $tipoNormalizado === 'error' ? 'advertencia' : $tipoNormalizado;
@endphp

<div {{ $attributes->merge(['class' => "zf-alerta zf-alerta--{$claseTipo}", 'role' => 'alert']) }}>
    @if ($titulo)
        <div class="fw-bold mb-1">{{ $titulo }}</div>
    @endif
    <div>{{ $slot }}</div>
</div>
