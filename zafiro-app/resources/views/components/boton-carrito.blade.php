@props([
    'arreglo' => null,
    'variante' => null,
    'cantidad' => 1,
    'endpoint' => null,
    'etiqueta' => 'Agregar al carrito',
    'irAlCarrito' => false,
])

<button
    type="button"
    class="btn zf-boton-carrito"
    data-carrito
    data-arreglo="{{ $arreglo }}"
    data-variante="{{ $variante }}"
    data-cantidad="{{ $cantidad }}"
    @if ($irAlCarrito) data-ir-carrito="1" @endif
    @if ($endpoint) data-endpoint="{{ $endpoint }}" @endif
    {{ $attributes }}
>
    {{ $etiqueta }}
</button>
