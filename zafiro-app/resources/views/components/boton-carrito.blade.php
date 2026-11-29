@props([
    'arreglo' => null,
    'variante' => null,
    'cantidad' => 1,
    'endpoint' => null,
    'etiqueta' => 'Agregar al carrito',
])

<button
    type="button"
    class="btn zf-boton-carrito"
    data-carrito
    data-arreglo="{{ $arreglo }}"
    data-variante="{{ $variante }}"
    data-cantidad="{{ $cantidad }}"
    @if ($endpoint) data-endpoint="{{ $endpoint }}" @endif
    {{ $attributes }}
>
    {{ $etiqueta }}
</button>
