@props([
    'nombre' => 'Arreglo Zafiro',
    'ocasion' => 'Especial',
    'precio' => '0.00',
    'formato' => null,
    'variante' => null,
    'descripcion' => null,
    'ruta' => null,
    'imagen' => null,
    'irAlCarrito' => false,
])

<article {{ $attributes->merge(['class' => 'card zf-tarjeta p-3']) }}>
    <div class="zf-tarjeta-imagen rounded-3">
        @if ($imagen)
            <img class="w-100 h-100 rounded-3 object-fit-cover" src="{{ $imagen }}" alt="{{ $nombre }}">
        @else
            <svg viewBox="0 0 100 100" aria-hidden="true" fill="currentColor">
                <circle cx="50" cy="30" r="15"></circle>
                <circle cx="70" cy="45" r="14"></circle>
                <circle cx="62" cy="68" r="14"></circle>
                <circle cx="38" cy="68" r="14"></circle>
                <circle cx="30" cy="45" r="14"></circle>
                <circle cx="50" cy="50" r="10" fill="#ffffe3"></circle>
                <path d="M48 58h4v34h-4z" fill="#3c4c24"></path>
            </svg>
        @endif
    </div>

    <div class="card-body px-1 pb-0">
        <span class="zf-etiqueta">{{ $ocasion }}</span>
        @if ($formato)
            <span class="text-muted small ms-2">{{ $formato }}</span>
        @endif
        <h3 class="h5 mt-3 mb-2">{{ $nombre }}</h3>

        @if ($descripcion)
            <p class="text-muted small">{{ $descripcion }}</p>
        @endif

        <div class="d-flex justify-content-between align-items-center gap-2 mt-3">
            <span class="zf-tarjeta-precio">Desde L {{ $precio }}</span>
            <div class="d-flex gap-2">
                @if ($ruta)
                    <a class="btn btn-sm btn-outline-secondary rounded-pill" href="{{ $ruta }}">Ver arreglo</a>
                @endif
                <x-boton-carrito
                    :arreglo="$nombre"
                    :variante="$variante"
                    :ir-al-carrito="$irAlCarrito"
                    etiqueta="Agregar"
                />
            </div>
        </div>
    </div>
</article>
