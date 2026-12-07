document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('mis-pedidos');
    const url = contenedor.dataset.url;

    const lista = document.getElementById('lista-pedidos');
    const filtros = document.getElementById('filtros-pedidos');
    const campoBuscar = document.getElementById('buscar-pedidos');
    const campoPeriodo = document.getElementById('periodo-pedidos');
    const botonLimpiar = document.getElementById('btn-limpiar-pedidos');
    const botonMas = document.getElementById('btn-mas-pedidos');

    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPedido'));
    const tituloModal = document.getElementById('modalPedidoTitulo');
    const detalle = document.getElementById('detalle-pedido');
    const botonFactura = document.getElementById('btn-factura');
    const botonPagar = document.getElementById('btn-pagar');

    const dinero = new Intl.NumberFormat('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const iconos = { hecho: 'check-lg', actual: 'flower1', pendiente: '', cancelado: 'x-lg' };

    let estado = '';
    let pagina = 1;
    let espera;
    let peticion = 0;

    function escapar(texto) {
        const reemplazos = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(texto ?? '').replace(/[&<>"']/g, (caracter) => reemplazos[caracter]);
    }

    function lempiras(monto) {
        return `L ${dinero.format(monto)}`;
    }

    function hayBusqueda() {
        return campoBuscar.value.trim() !== '' || campoPeriodo.value !== '';
    }

    function etiquetaEstado(datos) {
        return `<span class="pdc-estado" style="--estado: ${escapar(datos.color)}">${escapar(datos.nombre)}</span>`;
    }

    function foto(imagen, esDiseno, texto, pequena = false) {
        const clase = `pdc-foto${pequena ? ' pdc-foto--pequena' : ''}`;
        const marca = esDiseno ? '<span class="pdc-etiqueta-3d">3D</span>' : '';

        if (imagen) {
            return `<div class="${clase}"><img src="${escapar(imagen)}" alt="${escapar(texto)}" loading="lazy">${marca}</div>`;
        }

        return `<div class="${clase} pdc-foto--vacia" aria-hidden="true"><i class="bi bi-${esDiseno ? 'badge-3d' : 'flower1'}"></i>${marca}</div>`;
    }

    function textoEntrega(pedido) {
        if (!pedido.fecha_entrega) return '';
        const tipo = pedido.tipo_entrega === 'retiro_tienda'
            ? '<i class="bi bi-shop"></i> Retiro en tienda'
            : '<i class="bi bi-truck"></i> Entrega';
        return `<li>${tipo} el ${escapar(pedido.fecha_entrega)}</li>`;
    }

    function tarjeta(pedido) {
        return `
            <article class="pdc-pedido">
                <div class="pdc-pedido-encabezado">
                    <div class="pdc-identidad">
                        ${foto(pedido.imagen, pedido.es_diseno, pedido.resumen)}
                        <div>
                            <span class="pdc-codigo">${escapar(pedido.codigo)}</span>
                            <span class="pdc-fecha">Pedido el ${escapar(pedido.fecha)}</span>
                        </div>
                    </div>
                    ${etiquetaEstado(pedido.estado)}
                </div>
                <p class="pdc-resumen">${escapar(pedido.resumen)}</p>
                <ul class="pdc-datos">
                    <li><i class="bi bi-box2-heart"></i> ${pedido.articulos} ${pedido.articulos === 1 ? 'artículo' : 'artículos'}</li>
                    ${textoEntrega(pedido)}
                </ul>
                <div class="pdc-pie">
                    <strong class="pdc-total">${lempiras(pedido.total)}</strong>
                    <button type="button" class="prf-btn prf-btn--pequeno" data-pedido="${pedido.id}" data-codigo="${escapar(pedido.codigo)}">
                        Ver seguimiento <i class="bi bi-arrow-right"></i>
                    </button>
                </div>
            </article>`;
    }

    function vacio() {
        if (hayBusqueda()) {
            return '<div class="pdc-vacio"><i class="bi bi-search-heart"></i>No encontramos pedidos con esa búsqueda.</div>';
        }

        const mensajes = {
            '': 'Aún no tienes pedidos. Cuando compres, aquí podrás seguirlos paso a paso.',
            en_curso: 'No tienes pedidos en curso.',
            entregado: 'Todavía no tienes pedidos entregados.',
            cancelado: 'No tienes pedidos cancelados.',
        };
        return `<div class="pdc-vacio"><i class="bi bi-flower2"></i>${mensajes[estado]}</div>`;
    }

    async function cargar(agregar = false) {
        const numero = ++peticion;
        botonMas.disabled = true;
        botonLimpiar.hidden = !hayBusqueda();

        if (!agregar) {
            lista.style.opacity = '0.5';
            lista.setAttribute('aria-busy', 'true');
        }

        const parametros = new URLSearchParams({ page: pagina });
        if (estado) parametros.set('estado', estado);
        if (campoBuscar.value.trim()) parametros.set('buscar', campoBuscar.value.trim());
        if (campoPeriodo.value) parametros.set('periodo', campoPeriodo.value);

        try {
            const datos = await zafiroFetch.get(`${url}?${parametros}`);
            if (numero !== peticion) return;

            const html = datos.pedidos.map(tarjeta).join('');
            lista.innerHTML = agregar ? lista.innerHTML + html : (html || vacio());

            if (datos.conteos) {
                filtros.querySelectorAll('[data-conteo]').forEach((conteo) => {
                    conteo.textContent = datos.conteos[conteo.dataset.conteo] ?? 0;
                });
            }

            botonMas.hidden = !datos.hay_mas;
        } catch (error) {
            if (numero !== peticion) return;
            if (agregar) {
                pagina -= 1;
            } else {
                lista.innerHTML = error.estado === 429
                    ? '<div class="pdc-vacio">Hiciste muchas búsquedas seguidas. Espera un momento e intenta de nuevo.</div>'
                    : '<div class="pdc-vacio">No se pudieron cargar tus pedidos.</div>';
            }
        } finally {
            if (numero === peticion) {
                botonMas.disabled = false;
                lista.style.opacity = '';
                lista.removeAttribute('aria-busy');
            }
        }
    }

    function reiniciar() {
        pagina = 1;
        cargar();
    }

    function linea(pasos) {
        return `<ol class="pdc-linea">${pasos.map((paso) => `
            <li class="pdc-paso pdc-paso--${paso.estado}">
                <span class="pdc-marca" aria-hidden="true">${iconos[paso.estado] ? `<i class="bi bi-${iconos[paso.estado]}"></i>` : ''}</span>
                <div>
                    <strong>${escapar(paso.nombre)}</strong>
                    <span class="pdc-paso-fecha">${paso.fecha ? escapar(paso.fecha) : 'Próximamente'}</span>
                    ${paso.comentario ? `<p>${escapar(paso.comentario)}</p>` : ''}
                </div>
            </li>`).join('')}</ol>`;
    }

    function bloqueEntrega(entrega) {
        if (!entrega) return '';
        const esRetiro = entrega.tipo === 'retiro_tienda';

        return `
            <div class="pdc-bloque">
                <h3><i class="bi bi-${esRetiro ? 'shop' : 'truck'}"></i> ${esRetiro ? 'Retiro en tienda' : 'Entrega a domicilio'}</h3>
                <p><strong>${escapar(entrega.fecha)}</strong>${entrega.turno ? ` · ${escapar(entrega.turno)}` : ''}</p>
                <p>Recibe: ${escapar(entrega.destinatario)} · ${escapar(entrega.telefono)}</p>
                ${entrega.direccion ? `<p>${escapar(entrega.direccion)}</p>` : ''}
                ${entrega.referencias ? `<p class="text-muted">${escapar(entrega.referencias)}</p>` : ''}
                ${entrega.es_sorpresa ? '<p><i class="bi bi-gift"></i> Es una sorpresa</p>' : ''}
                ${entrega.entregado_en ? `<p><i class="bi bi-check2-circle"></i> Entregado el ${escapar(entrega.entregado_en)}${entrega.recibido_por ? ` a ${escapar(entrega.recibido_por)}` : ''}</p>` : ''}
            </div>`;
    }

    function pintarDetalle(pedido) {
        const articulos = pedido.items.map((item) => `
            <div class="pdc-articulo">
                <div class="pdc-articulo-info">
                    ${foto(item.imagen, Boolean(item.diseno), item.descripcion, true)}
                    <span>
                        ${item.cantidad} × ${escapar(item.descripcion)}
                        ${item.diseno ? `<small><i class="bi bi-badge-3d"></i> Tu diseño: ${escapar(item.diseno)}</small>` : ''}
                        ${item.para ? `<small>Para: ${escapar(item.para)}</small>` : ''}
                    </span>
                </div>
                <span class="pdc-articulo-total">${lempiras(item.total)}</span>
            </div>`).join('');

        const t = pedido.totales;

        detalle.innerHTML = `
            <div class="pdc-cabecera">
                <div>
                    <span class="pdc-codigo">${escapar(pedido.codigo)}</span>
                    <span class="pdc-fecha">Pedido el ${escapar(pedido.fecha)} · ${escapar(pedido.tienda)}</span>
                </div>
                ${etiquetaEstado(pedido.estado)}
            </div>
            ${pedido.motivo_cancelacion ? `<div class="pdc-aviso"><i class="bi bi-info-circle"></i> ${escapar(pedido.motivo_cancelacion)}</div>` : ''}
            ${pedido.pago_url ? '<div class="pdc-aviso"><i class="bi bi-bag-check"></i> Tu pedido ya está listo. Págalo para que podamos entregártelo.</div>' : ''}
            ${pedido.cambiar_pago_url ? '<div class="pdc-aviso"><i class="bi bi-cash-coin"></i> Pagarás en efectivo al recibir tu pedido. Si prefieres, puedes cambiar el método de pago.</div>' : ''}
            <div class="row g-4">
                <div class="col-md-5">
                    <h3 class="h6 fw-bold mb-3">Seguimiento</h3>
                    ${linea(pedido.linea)}
                </div>
                <div class="col-md-7">
                    ${bloqueEntrega(pedido.entrega)}
                    <div class="pdc-bloque">
                        <h3><i class="bi bi-flower1"></i> Tu pedido</h3>
                        ${articulos}
                    </div>
                    <div class="pdc-bloque">
                        <div class="pdc-fila"><span>Subtotal</span><span>${lempiras(t.subtotal)}</span></div>
                        ${t.descuento > 0 ? `<div class="pdc-fila"><span>Descuento</span><span>− ${lempiras(t.descuento)}</span></div>` : ''}
                        <div class="pdc-fila"><span>Envío</span><span>${t.envio > 0 ? lempiras(t.envio) : 'Gratis'}</span></div>
                        <div class="pdc-fila"><span>ISV 15%</span><span>${lempiras(t.isv)}</span></div>
                        <div class="pdc-fila pdc-fila--total"><span>Total</span><span>${lempiras(t.total)}</span></div>
                    </div>
                    ${pedido.pago ? `
                    <div class="pdc-bloque">
                        <h3><i class="bi bi-credit-card"></i> Pago</h3>
                        <div class="pdc-fila">
                            <span>${escapar(pedido.pago.metodo)}${pedido.pago.detalle ? ` · ${escapar(pedido.pago.detalle)}` : ''}</span>
                            <span>${escapar(pedido.pago.estado)}</span>
                        </div>
                    </div>` : ''}
                    ${pedido.notas ? `<p class="small text-muted mb-0"><i class="bi bi-chat-heart"></i> ${escapar(pedido.notas)}</p>` : ''}
                </div>
            </div>`;

        botonFactura.classList.toggle('d-none', !pedido.factura_url);
        if (pedido.factura_url) botonFactura.href = pedido.factura_url;
        const urlPago = pedido.pago_url || pedido.cambiar_pago_url;
        botonPagar.classList.toggle('d-none', !urlPago);
        if (urlPago) {
            botonPagar.href = urlPago;
            botonPagar.innerHTML = pedido.pago_url
                ? '<i class="bi bi-credit-card"></i> Pagar pedido'
                : '<i class="bi bi-arrow-left-right"></i> Cambiar método de pago';
        }
    }

    async function abrir(boton) {
        tituloModal.textContent = `Pedido ${boton.dataset.codigo}`;
        detalle.innerHTML = '<p class="text-muted mb-0">Cargando seguimiento...</p>';
        botonFactura.classList.add('d-none');
        botonPagar.classList.add('d-none');
        modal.show();

        try {
            pintarDetalle(await zafiroFetch.get(`${url}/${boton.dataset.pedido}`));
        } catch (error) {
            detalle.innerHTML = '<div class="pdc-aviso">No se pudo cargar el pedido. Intenta de nuevo.</div>';
        }
    }

    campoBuscar.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(reiniciar, 250);
    });

    campoPeriodo.addEventListener('change', reiniciar);

    botonLimpiar.addEventListener('click', () => {
        campoBuscar.value = '';
        campoPeriodo.value = '';
        reiniciar();
    });

    filtros.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-estado]');
        if (!boton) return;
        filtros.querySelectorAll('button').forEach((otro) => otro.setAttribute('aria-pressed', String(otro === boton)));
        estado = boton.dataset.estado;
        reiniciar();
    });

    botonMas.addEventListener('click', () => {
        pagina += 1;
        cargar(true);
    });

    lista.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-pedido]');
        if (boton) abrir(boton);
    });

    cargar();
});