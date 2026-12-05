(() => {
    const pagina = document.getElementById('carritoPagina');
    const raiz = pagina ?? document.querySelector('[data-carrito-url]');
    if (!raiz) return; // esta página no tiene carrito

    const base = raiz.dataset.carritoUrl; // /api/carrito
    const urlLogin = raiz.dataset.loginUrl ?? '/login';
    const offcanvasEl = document.getElementById('offcanvasCarrito');

    const esc = (texto) => String(texto ?? '').replace(/[&<>"']/g, (c) => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
    ));
    const dinero = (n) => 'L ' + Number(n).toLocaleString('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const cantidadReceta = (n) => Number(n).toLocaleString('es-HN', { maximumFractionDigits: 2 });

    let estado = null;                 // último resumen que mandó el servidor
    const plantillas = JSON.parse(document.getElementById('plantillasTarjeta')?.textContent ?? '[]');
    const abiertos = new Set();        // secciones desplegadas, para no cerrarlas al repintar

    const avisar = (mensaje, tipo = 'danger') => {
        const caja = document.getElementById('carritoAvisoPagina') ?? document.getElementById('carritoAviso');
        if (!caja) return;
        caja.innerHTML = `<div class="alert alert-${tipo} alert-dismissible fade show" role="alert">${esc(mensaje)}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div>`;
    };

    const manejarError = (error) => {
        if (error.estado === 401) {
            window.location.href = urlLogin;
            return;
        }
        if (error.estado === 403) {
            avisar('El carrito es solo para clientes. Entra con una cuenta de cliente.');
            return;
        }
        const primero = Object.values(error.datos?.errors ?? {})[0]?.[0];
        avisar(primero ?? error.datos?.message ?? 'No se pudo completar la acción.');
    };

    const aplicar = (respuesta) => {
        estado = respuesta.datos;
        pintar();
        window.dispatchEvent(new CustomEvent('zafiro:carrito-actualizado', { detail: respuesta }));
    };

    const cargar = async (silencioso = false) => {
        try {
            aplicar(await zafiroFetch.get(base));
        } catch (error) {
            if (silencioso && (error.estado === 401 || error.estado === 403)) return;
            manejarError(error);
        }
    };

    const agregar = async (producto, abrirOffcanvas = true) => {
        try {
            aplicar(await zafiroFetch.post(`${base}/items`, producto));
            if (abrirOffcanvas && !pagina && offcanvasEl) bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl).show();
            return { ok: true };
        } catch (error) {
            manejarError(error);
            return { ok: false, estado: error.estado };
        }
    };

    const cambiarItem = async (id, datos, mensajeOk = null) => {
        try {
            aplicar(await zafiroFetch.patch(`${base}/items/${id}`, datos));
            if (mensajeOk) avisar(mensajeOk, 'success');
        } catch (error) {
            manejarError(error);
        }
    };

    const quitarItem = async (id) => {
        try {
            aplicar(await zafiroFetch.delete(`${base}/items/${id}`));
        } catch (error) {
            manejarError(error);
        }
    };

    const aplicarCupon = async (codigo) => {
        try {
            aplicar(await zafiroFetch.post(`${base}/cupon`, { codigo }));
            avisar('Cupón aplicado.', 'success');
        } catch (error) {
            manejarError(error);
        }
    };

    const quitarCupon = async () => {
        try {
            aplicar(await zafiroFetch.delete(`${base}/cupon`));
        } catch (error) {
            manejarError(error);
        }
    };

    const pintar = () => {
        const items = estado?.items ?? [];

        document.querySelectorAll('#carritoContador, [data-carrito-contador]').forEach((el) => {
            el.textContent = estado?.cantidad_total ?? 0;
        });

        pintarOffcanvas(items);
        if (pagina) pintarPagina(items);
    };

    const controlesCantidad = (item) => `
        <div class="d-inline-flex align-items-center gap-1">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-menos="${item.id}" aria-label="Quitar uno">−</button>
            <span class="px-2">${item.cantidad}</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-mas="${item.id}" aria-label="Agregar uno">+</button>
        </div>`;

    const pintarOffcanvas = (items) => {
        const lista = document.getElementById('carritoLista');
        const pie = document.getElementById('carritoPie');
        if (!lista) return;

        if (!items.length) {
            lista.innerHTML = '<p class="text-muted">Tu carrito está vacío.</p>';
            if (pie) pie.innerHTML = '';
            return;
        }

        lista.innerHTML = items.map((item) => `
            <div class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">
                <div>
                    <strong>${esc(item.descripcion)}</strong>
                    <div class="small text-muted">${dinero(item.precio_unitario)} c/u</div>
                </div>
                <div class="text-end">
                    ${controlesCantidad(item)}
                    <div class="small">${dinero(item.total_linea)}</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger" data-quitar="${item.id}" aria-label="Quitar del carrito">&times;</button>
            </div>`).join('');

        if (pie) {
            pie.innerHTML = `
                <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><strong>${dinero(estado.subtotal)}</strong></div>
                <a class="btn zf-boton-secundario w-100 mb-2" href="${esc(raiz.dataset.paginaUrl)}">Ver carrito completo</a>
                <a class="btn zf-boton-principal w-100" href="${esc(raiz.dataset.checkoutUrl)}">Pagar</a>`;
        }
    };

    const filaPlantillas = (seleccionada) => `
        <option value="">Sin tarjeta</option>
        ${plantillas.map((p) => `<option value="${p.id}" ${Number(seleccionada) === p.id ? 'selected' : ''}>${esc(p.nombre)}</option>`).join('')}`;

    const lineaPagina = (item) => {
        const idReceta = `receta-${item.id}`;
        const idDedic = `dedicatoria-${item.id}`;

        return `
        <div class="card zf-tarjeta mb-3" data-linea="${item.id}">
            <div class="card-body">
                <div class="d-flex gap-3">
                    ${item.imagen
            ? `<img src="${esc(item.imagen)}" alt="" width="96" height="96" class="rounded-3 object-fit-cover flex-shrink-0">`
            : '<div class="rounded-3 bg-light flex-shrink-0" style="width:96px;height:96px"></div>'}
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <h2 class="h5 mb-1">${esc(item.descripcion)}</h2>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-quitar="${item.id}" aria-label="Quitar del carrito">&times;</button>
                        </div>
                        <div class="text-muted small">${dinero(item.precio_unitario)} c/u
                            ${item.promocion ? `<span class="badge bg-success ms-1">${esc(item.promocion)}: −${dinero(item.descuento)}</span>` : ''}
                            ${item.tipo === 'diseno' ? '<span class="badge bg-secondary ms-1">Diseño propio</span>' : ''}
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            ${controlesCantidad(item)}
                            <strong>${dinero(item.total_linea)}</strong>
                        </div>
                        <div class="mt-2 d-flex gap-3 small">
                            <a data-bs-toggle="collapse" href="#${idReceta}" role="button" aria-expanded="false">Ver receta</a>
                            <a data-bs-toggle="collapse" href="#${idDedic}" role="button" aria-expanded="false">Dedicatoria</a>
                        </div>
                    </div>
                </div>

                <div class="collapse mt-3 ${abiertos.has(idReceta) ? 'show' : ''}" id="${idReceta}" data-colapso="${idReceta}">
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="fw-semibold mb-1">Qué lleva este arreglo</div>
                        <ul class="mb-0 small">
                            ${item.receta.map((r) => `<li>${cantidadReceta(r.cantidad)} × ${esc(r.insumo)}</li>`).join('')}
                        </ul>
                    </div>
                </div>

                <div class="collapse mt-3 ${abiertos.has(idDedic) ? 'show' : ''}" id="${idDedic}" data-colapso="${idDedic}">
                    <div class="border rounded-3 p-3">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small mb-0">Diseño de la tarjeta</label>
                                <select class="form-select form-select-sm" data-campo="plantilla_tarjeta_id">${filaPlantillas(item.plantilla_tarjeta_id)}</select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small mb-0">Para</label>
                                <input class="form-control form-control-sm" maxlength="100" data-campo="dedicatoria_para" value="${esc(item.dedicatoria_para)}">
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-0">Mensaje</label>
                                <textarea class="form-control form-control-sm" rows="2" maxlength="500" data-campo="dedicatoria_mensaje">${esc(item.dedicatoria_mensaje)}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small mb-0">De parte de</label>
                                <input class="form-control form-control-sm" maxlength="100" data-campo="dedicatoria_firma" value="${esc(item.dedicatoria_firma)}">
                            </div>
                            <div class="col-md-6 d-flex align-items-end justify-content-end">
                                <button type="button" class="btn btn-sm zf-boton-secundario" data-guardar-dedicatoria="${item.id}">Guardar dedicatoria</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>`;
    };

    const pintarPagina = (items) => {
        const lineas = document.getElementById('carritoLineas');
        const resumen = document.getElementById('carritoResumen');

        if (!items.length) {
            lineas.innerHTML = `
                <div class="text-center py-5">
                    <p class="lead mb-3">Tu carrito está vacío.</p>
                    <a class="btn zf-boton-principal" href="${esc(raiz.dataset.catalogoUrl)}">Ver el catálogo</a>
                </div>`;
            resumen.innerHTML = '';
            return;
        }

        lineas.innerHTML = items.map(lineaPagina).join('');

        const cupon = estado.cupon;
        resumen.innerHTML = `
            <div class="card zf-tarjeta">
                <div class="card-body">
                    <h2 class="h5">Resumen</h2>

                    <label class="form-label small mt-2" for="campoCupon">¿Tienes un cupón?</label>
                    ${cupon ? `
                        <div class="d-flex justify-content-between align-items-center border rounded-3 px-3 py-2">
                            <span><strong>${esc(cupon.codigo)}</strong><span class="small text-muted d-block">${esc(cupon.descripcion ?? '')}</span></span>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-quitar-cupon>Quitar</button>
                        </div>` : `
                        <div class="input-group">
                            <input id="campoCupon" class="form-control" maxlength="30" placeholder="CÓDIGO" autocomplete="off">
                            <button type="button" class="btn zf-boton-secundario" data-aplicar-cupon>Aplicar</button>
                        </div>`}
                    ${estado.cupon_mensaje ? `<div class="small text-danger mt-1">${esc(estado.cupon_mensaje)}</div>` : ''}

                    <hr>
                    <div class="d-flex justify-content-between"><span>Subtotal</span><span>${dinero(estado.subtotal)}</span></div>
                    ${cupon ? `<div class="d-flex justify-content-between text-success"><span>Cupón ${esc(cupon.codigo)}</span><span>−${dinero(estado.descuento_cupon)}</span></div>` : ''}
                    <div class="d-flex justify-content-between"><span>ISV (15%)</span><span>${dinero(estado.isv)}</span></div>
                    <hr>
                    <div class="d-flex justify-content-between fs-5"><strong>Total estimado</strong><strong>${dinero(estado.total)}</strong></div>
                    <div class="small text-muted mb-3">El envío se calcula en el checkout según tu zona.</div>
                    <a class="btn zf-boton-principal w-100" href="${esc(raiz.dataset.checkoutUrl)}">Continuar con la compra</a>
                </div>
            </div>`;
    };

    document.addEventListener('click', (evento) => {
        const blanco = evento.target;
        const buscar = (selector) => blanco.closest(selector);
        const item = (clave) => estado?.items.find((i) => i.id === Number(buscar(`[${clave}]`).getAttribute(clave)));

        if (buscar('[data-mas]')) {
            const i = item('data-mas');
            cambiarItem(i.id, { cantidad: i.cantidad + 1 });
        } else if (buscar('[data-menos]')) {
            const i = item('data-menos');
            i.cantidad > 1 ? cambiarItem(i.id, { cantidad: i.cantidad - 1 }) : quitarItem(i.id);
        } else if (buscar('[data-quitar]')) {
            quitarItem(Number(buscar('[data-quitar]').dataset.quitar));
        } else if (buscar('[data-guardar-dedicatoria]')) {
            const id = Number(buscar('[data-guardar-dedicatoria]').dataset.guardarDedicatoria);
            const caja = buscar('[data-linea]');
            const datos = {};
            caja.querySelectorAll('[data-campo]').forEach((campo) => {
                datos[campo.dataset.campo] = campo.value === '' ? null : campo.value;
            });
            cambiarItem(id, datos, 'Dedicatoria guardada.');
        } else if (buscar('[data-aplicar-cupon]')) {
            const codigo = document.getElementById('campoCupon').value.trim();
            if (codigo) aplicarCupon(codigo);
        } else if (buscar('[data-quitar-cupon]')) {
            quitarCupon();
        }
    });

    document.addEventListener('shown.bs.collapse', (e) => e.target.dataset.colapso && abiertos.add(e.target.dataset.colapso));
    document.addEventListener('hidden.bs.collapse', (e) => e.target.dataset.colapso && abiertos.delete(e.target.dataset.colapso));

    window.addEventListener('zafiro:agregar-carrito', async (evento) => {
        const { variante, cantidad, irAlCarrito } = evento.detail;
        if (!variante) {
            avisar('Escoge el tamaño del arreglo antes de agregarlo.');
            return;
        }
        const agregado = await agregar(
            { variante_arreglo_id: Number(variante), cantidad: Number(cantidad) || 1 },
            !irAlCarrito,
        );
        if (agregado.ok && irAlCarrito) {
            window.location.href = raiz.dataset.paginaUrl ?? '/carrito';
        } else if (!agregado.ok && agregado.estado !== 401 && irAlCarrito && !pagina && offcanvasEl) {
            bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl).show();
        }
    });

    offcanvasEl?.addEventListener('show.bs.offcanvas', () => cargar(false));

    cargar(!pagina);
})();
