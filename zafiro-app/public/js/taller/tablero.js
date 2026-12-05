/**
 * I5 - Pantalla 5.2: tablero Kanban con los arreglos de la base.
 * Filtros en vivo, actualización automática cada minuto y receta de cada arreglo en un modal.
 */
document.addEventListener('DOMContentLoaded', () => {
    const tablero = document.getElementById('tablero');
    const url = tablero.dataset.url;
    const urlReceta = tablero.dataset.receta;   // /api/taller/arreglos/0/receta: el 0 se cambia por el arreglo
    const modalReceta = new bootstrap.Modal(document.getElementById('modalReceta'));
    const columnas = ['pendiente', 'en_armado', 'listo', 'en_ruta', 'entregado'];
    const filtros = {
        fecha: document.getElementById('filtroFecha'),
        tienda: document.getElementById('filtroTienda'),       // no existe para el florista
        florista: document.getElementById('filtroFlorista'),   // no existe para el florista
    };

    async function cargar() {
        const parametros = new URLSearchParams();
        Object.entries(filtros).forEach(([nombre, campo]) => {
            if (campo?.value) {
                parametros.set(nombre, campo.value);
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

        if (tarjetas.length === 0) {
            contenedor.innerHTML = '<p class="tl-vacio">Sin arreglos en esta etapa.</p>';
            return;
        }

        contenedor.innerHTML = tarjetas.map((t) => tarjeta(t, clave)).join('');
    }

    function tarjeta(t, clave) {
        const chipPago = t.pago
            ? `<span class="tl-chip ${t.pago === 'Pagado' ? 'tl-chip-verde' : 'tl-chip-amarillo'}">${Zafiro.escaparHtml(t.pago)}</span>`
            : '';
        const chipRetiro = t.retiro ? '<span class="tl-chip">Retiro en tienda</span>' : '';
        const florista = clave === 'en_ruta' || clave === 'entregado'
            ? ''
            : `<p class="small"><i class="bi bi-person"></i> ${Zafiro.escaparHtml(t.florista ?? 'Sin florista asignado')}</p>`;
        // Solo los arreglos (no los pedidos completos) tienen receta para armar
        const botonReceta = t.item_id
            ? `<button type="button" class="btn btn-sm btn-suave" data-receta="${t.item_id}">Ver receta</button>`
            : '';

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
                <div class="d-flex flex-wrap gap-2 mt-2">${botonReceta}</div>
            </article>`;
    }

    // Receta del arreglo en un modal
    tablero.addEventListener('click', async (evento) => {
        const boton = evento.target.closest('button[data-receta]');   // solo los botones: el tablero también tiene data-receta
        if (!boton) {
            return;
        }

        try {
            const respuesta = await Zafiro.enviarJson(urlReceta.replace('/0/receta', `/${boton.dataset.receta}/receta`));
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
        } catch (error) {
            Zafiro.mostrarAlerta(error.mensaje, 'danger');
        }
    });

    Object.values(filtros).forEach((campo) => campo?.addEventListener('change', cargar));
    document.getElementById('btnActualizar').addEventListener('click', cargar);

    cargar();
    setInterval(cargar, 60000);   // se actualiza solo cada minuto
});