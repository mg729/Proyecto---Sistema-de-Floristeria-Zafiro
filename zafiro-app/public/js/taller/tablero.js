/**
 * I5 - Pantalla 5.2: tablero Kanban con los arreglos de la base.
 * Filtros y buscador en vivo, botones para mover cada arreglo, receta en un modal
 * y actualización automática cada minuto.
 */
document.addEventListener('DOMContentLoaded', () => {
    const tablero = document.getElementById('tablero');
    const url = tablero.dataset.url;
    const esAdmin = tablero.dataset.esAdmin === '1';
    const modalReceta = new bootstrap.Modal(document.getElementById('modalReceta'));
    const columnas = ['pendiente', 'en_armado', 'listo', 'en_ruta', 'entregado'];
    const filtros = {
        buscar: document.getElementById('filtroBuscar'),
        fecha: document.getElementById('filtroFecha'),
        tienda: document.getElementById('filtroTienda'),       // no existe para el florista
        florista: document.getElementById('filtroFlorista'),   // no existe para el florista
    };

    // Las direcciones vienen con un 0 en lugar del número del arreglo
    const direccion = (plantilla, id) => plantilla.replace('/0/', `/${id}/`);

    async function cargar() {
        const parametros = new URLSearchParams();
        Object.entries(filtros).forEach(([nombre, campo]) => {
            if (campo?.value.trim()) {
                parametros.set(nombre, campo.value.trim());
            }
        });

        try {
            const respuesta = await Zafiro.enviarJson(`${url}?${parametros}`);
            columnas.forEach((clave) => pintarColumna(clave, respuesta.datos[clave] ?? []));
        } catch (error) {
            Zafiro.mostrarAlerta(error.mensaje, 'danger');
        }
    }

    function pintarColumna(clave, tarjetas) {
        document.getElementById(`contador-${clave}`).textContent = tarjetas.length;
        const contenedor = document.getElementById(`columna-${clave}`);

        contenedor.innerHTML = tarjetas.length
            ? tarjetas.map((t) => tarjeta(t, clave)).join('')
            : '<p class="tl-vacio">Sin arreglos en esta etapa.</p>';
    }

    // Botones según la etapa: Pendiente → En Armado → Listo
    function botones(t) {
        const lista = [];

        if (t.estado === 'pendiente') {
            if (esAdmin) {
                lista.push(`<button type="button" class="btn btn-sm btn-suave" data-accion="florista" data-id="${t.item_id}">${t.florista_id ? 'Cambiar florista' : 'Asignar florista'}</button>`);
            }
            if (t.florista_id) {
                lista.push(`<button type="button" class="btn btn-sm btn-primary" data-accion="en_armado" data-id="${t.item_id}">Pasar a En Armado</button>`);
            }
        } else if (t.estado === 'en_armado') {
            lista.push(`<button type="button" class="btn btn-sm btn-primary" data-accion="listo" data-id="${t.item_id}">Marcar Listo</button>`);
        } else if (t.estado === 'listo' && esAdmin && t.entregar_tienda) {
            lista.push(`<button type="button" class="btn btn-sm btn-primary" data-accion="tienda" data-id="${t.pedido_id}">Entregar en tienda</button>`);
        }

        if (t.item_id) {
            lista.push(`<button type="button" class="btn btn-sm btn-suave" data-accion="receta" data-id="${t.item_id}">Ver receta</button>`);
        }

        return lista.join('');
    }

    function tarjeta(t, clave) {
        const chipPago = t.pago
            ? `<span class="tl-chip ${t.pago === 'Pagado' ? 'tl-chip-verde' : 'tl-chip-amarillo'}">${Zafiro.escaparHtml(t.pago)}</span>`
            : '';
        const chipRetiro = t.retiro ? '<span class="tl-chip">Retiro en tienda</span>' : '';
        const florista = clave === 'en_ruta' || clave === 'entregado'
            ? ''
            : `<p class="small"><i class="bi bi-person"></i> ${Zafiro.escaparHtml(t.florista ?? 'Sin florista asignado')}</p>`;

        return `
            <article class="tl-tarjeta">
                <div class="d-flex gap-2 align-items-center">
                    <div class="tl-foto"><i class="bi bi-flower1"></i></div>
                    <div>
                        <h3>${Zafiro.escaparHtml(t.pedido)}</h3>
                        <p>${Zafiro.escaparHtml(t.cliente)}</p>
                    </div>
                </div>
                <span class="tl-chip">${Zafiro.escaparHtml(t.entrega)}</span>
                ${chipPago}
                ${chipRetiro}
                <p class="tl-descripcion">${Zafiro.escaparHtml(t.descripcion)}</p>
                ${florista}
                <div class="d-flex flex-wrap gap-2 mt-2">${botones(t)}</div>
            </article>`;
    }

    async function verReceta(id) {
        const respuesta = await Zafiro.enviarJson(direccion(tablero.dataset.receta, id));
        const receta = respuesta.datos;

        document.getElementById('tituloReceta').textContent = `Receta · ${receta.pedido}`;
        document.getElementById('descripcionReceta').textContent =
            `${receta.cantidad > 1 ? `${receta.cantidad} × ` : ''}${receta.descripcion}`;
        document.getElementById('tablaReceta').innerHTML = receta.insumos.length
            ? receta.insumos.map((s) => `
                <tr>
                    <td>${Zafiro.escaparHtml(s.nombre)}</td>
                    <td class="text-end">${Zafiro.cantidad(s.cantidad)} ${Zafiro.escaparHtml(s.unidad)}</td>
                </tr>`).join('')
            : '<tr><td colspan="2" class="text-center">Este arreglo no tiene receta registrada.</td></tr>';

        modalReceta.show();
    }

    // Retiro en tienda: si se paga en efectivo, el sistema cobra y factura en este paso
    async function entregarEnTienda(pedidoId) {
        const recibidoPor = prompt('¿Quién retiró el pedido? (nombre completo)');
        if (!recibidoPor?.trim()) {
            return;
        }

        const respuesta = await Zafiro.enviarJson(
            direccion(tablero.dataset.entregaTienda, pedidoId),
            'PATCH',
            { recibido_por: recibidoPor.trim() }
        );
        Zafiro.mostrarAlerta(respuesta.mensaje);
        cargar();
    }

    async function moverArreglo(id, estado) {
        const texto = estado === 'en_armado'
            ? '¿Empezar el armado? Se descontarán los insumos del inventario.'
            : '¿Marcar este arreglo como listo?';
        if (!confirm(texto)) {
            return;
        }

        const respuesta = await Zafiro.enviarJson(direccion(tablero.dataset.estado, id), 'PATCH', { estado });
        Zafiro.mostrarAlerta(respuesta.mensaje);
        cargar();
    }

    // Un solo escuchador para todos los botones de las tarjetas
    tablero.addEventListener('click', async (evento) => {
        const boton = evento.target.closest('button[data-accion]');
        if (!boton) {
            return;
        }

        boton.disabled = true;
        try {
            const { accion, id } = boton.dataset;
            if (accion === 'receta') {
                await verReceta(id);
            } else if (accion === 'florista') {
                abrirFlorista(id);
            } else if (accion === 'tienda') {
                await entregarEnTienda(id);
            } else {
                await moverArreglo(id, accion);
            }
        } catch (error) {
            Zafiro.mostrarAlerta(error.mensaje, 'danger');   // por ejemplo, 422 si faltan insumos
        } finally {
            boton.disabled = false;
        }
    });

    // Modal para asignar florista (solo existe para el admin)
    const formFlorista = document.getElementById('formFlorista');
    const modalFlorista = formFlorista ? new bootstrap.Modal(document.getElementById('modalFlorista')) : null;

    function abrirFlorista(id) {
        formFlorista.reset();
        Zafiro.limpiarErrores(formFlorista);
        formFlorista.dataset.id = id;
        modalFlorista.show();
    }

    formFlorista?.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        Zafiro.limpiarErrores(formFlorista);

        try {
            const respuesta = await Zafiro.enviarJson(
                direccion(tablero.dataset.florista, formFlorista.dataset.id),
                'PATCH',
                { florista_id: formFlorista.florista_id.value }
            );
            modalFlorista.hide();
            Zafiro.mostrarAlerta(respuesta.mensaje);
            cargar();
        } catch (error) {
            if (error.estado === 422) {
                Zafiro.mostrarErrores(formFlorista, error.errors);
            } else {
                Zafiro.mostrarAlerta(error.mensaje, 'danger');
            }
        }
    });

    filtros.buscar.addEventListener('input', Zafiro.esperar(cargar));
    [filtros.fecha, filtros.tienda, filtros.florista].forEach((campo) => campo?.addEventListener('change', cargar));
    document.getElementById('btnActualizar').addEventListener('click', cargar);

    cargar();
    setInterval(cargar, 60000);   // se actualiza solo cada minuto
});
