{{-- Carrito flotante. Se pone una sola vez en el layout público: <x-carrito-offcanvas /> --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasCarrito" aria-labelledby="offcanvasCarritoTitulo"
     data-carrito-url="{{ route('api.carrito.index') }}"
     data-pagina-url="{{ route('carrito') }}"
     data-checkout-url="{{ route('checkout') }}"
     data-login-url="{{ route('login') }}">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="offcanvasCarritoTitulo">Mi carrito</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
        <div id="carritoAviso"></div>
        <div id="carritoLista" class="flex-grow-1"></div>
        <div id="carritoPie" class="pt-3"></div>
    </div>
</div>

@pushOnce('scripts', 'carrito-js')
    <script src="{{ asset('js/carrito.js') }}" defer></script>
@endPushOnce
