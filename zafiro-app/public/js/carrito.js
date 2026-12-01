async function fetchCarrito(url, metodo = 'GET', datos = null) {
    if (typeof enviarJson === 'function') {
        return enviarJson(url, metodo, datos);
    }
    const opciones = {
        method: metodo,
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
    };
    if (datos) {
        opciones.headers['Content-Type'] = 'application/json';
        opciones.body = JSON.stringify(datos);
    }
    const res = await fetch(url, opciones);
    const json = await res.json().catch(() => ({}));
    if (!res.ok) throw { estado: res.status, ...json };
    return json;
}

async function cargarCarrito() {
    try {
        const res = await fetchCarrito('/api/carrito');
        pintarCarrito(res.datos);
    } catch (_) {}
}

async function agregarAlCarrito(payload) {
    const res = await fetchCarrito('/api/carrito/items', 'POST', payload);
    pintarCarrito(res.datos);
    const el = document.getElementById('offcanvasCarrito');
    if (el) bootstrap.Offcanvas.getOrCreateInstance(el).show();
}

async function actualizarCantidadItem(itemId, cantidad) {
    if (cantidad < 1) return eliminarItemCarrito(itemId);
    const res = await fetchCarrito(`/api/carrito/items/${itemId}`, 'PATCH', { cantidad });
    pintarCarrito(res.datos);
}

async function eliminarItemCarrito(itemId) {
    const res = await fetchCarrito(`/api/carrito/items/${itemId}`, 'DELETE');
    pintarCarrito(res.datos);
}

function pintarCarrito(carrito) {
    const items = carrito?.items ?? [];
    const totalItems = items.reduce((acc, i) => acc + Number(i.cantidad), 0);

    const badge = document.getElementById('carritoContador');
    if (badge) badge.textContent = totalItems;

    const lista = document.getElementById('carritoLista');
    if (!lista) return;

    if (!items.length) {
        lista.innerHTML = '<p class="text-muted">Tu carrito está vacío.</p>';
        return;
    }

    lista.innerHTML = items.map(item => `
        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
            <div>
                <strong>${item.variante_arreglo_id ? 'Arreglo #' + item.variante_arreglo_id : 'Diseño #' + item.diseno_personalizado_id}</strong>
            </div>
            <div class="d-flex align-items-center gap-1">
                <button class="btn btn-sm btn-outline-secondary" onclick="actualizarCantidadItem(${item.id}, ${item.cantidad - 1})">-</button>
                <span class="px-2">${item.cantidad}</span>
                <button class="btn btn-sm btn-outline-secondary" onclick="actualizarCantidadItem(${item.id}, ${item.cantidad + 1})">+</button>
                <button class="btn btn-sm btn-outline-danger ms-2" onclick="eliminarItemCarrito(${item.id})">&times;</button>
            </div>
        </div>
    `).join('');
}

document.addEventListener('DOMContentLoaded', () => {
    const offcanvas = document.getElementById('offcanvasCarrito');
    if (offcanvas) offcanvas.addEventListener('show.bs.offcanvas', cargarCarrito);
});
