/**
 * I5 - Inventario por sucursal: 
 * existencia con semáforo, buscador, lotes por vencer, lotes vencidos a merma y edición del mínimo
 */
document.addEventListener('DOMContentLoaded', () => {
    const tabla = document.getElementById('tablaInventario');
    const url = tabla.dataset.url;
    const selectTienda = document.getElementById('filtroTienda');
    const listaPorVencer = document.getElementById('listaPorVencer');
    const listaVencidos = document.getElementById('listaVencidos');
    const filtroBuscar = document.getElementById('filtroBuscar');
    const filtroSemaforo = document.getElementById('filtroSemaforo');
    const form = document.getElementById('formInventario');
    const modal = new bootstrap.Modal(document.getElementById('modalInventario'));
    let existencias = [];

    // Semáforo: rojo si está bajo el min, amarillo si no pasa del 150 % del mínimo, verde en otro caso
    function semaforo(fila) {
        const actual = Number(fila.stock_actual);
        const minimo = Number(fila.stock_minimo);

        if (actual < minimo) {
            return { clave: 'bajo', clase: 'tl-chip-rojo', texto: 'Bajo el mínimo' };
        }
        if (actual <= minimo * 1.5) {
            return { clave: 'cerca', clase: 'tl-chip-amarillo', texto: 'Cerca del mínimo' };
        }
        return { clave: 'suficiente', clase: 'tl-chip-verde', texto: 'Suficiente' };
    }

    async function cargar() {
        try {
            const respuesta = await Zafiro.enviarJson(`${url}?tienda_id=${encodeURIComponent(selectTienda.value)}`);
            existencias = respuesta.datos.existencias;
            pintarExistencias();
            pintarPorVencer(respuesta.datos.por_vencer);
            pintarVencidos(respuesta.datos.vencidos ?? []);
        } catch (error) {
            Zafiro.mostrarAlerta(error.mensaje, 'danger');
        }
    }

    function pintarExistencias() {
        const estados = existencias.map(semaforo);
        document.getElementById('kpiTotal').textContent = existencias.length;
        document.getElementById('kpiBajo').textContent = estados.filter((e) => e.clave === 'bajo').length;
        document.getElementById('kpiCerca').textContent = estados.filter((e) => e.clave === 'cerca').length;

        // Los KPI cuentan todo; la tabla solo muestra lo que pasa los filtros
        const texto = filtroBuscar.value.trim().toLowerCase();
        const visibles = existencias.filter((fila) =>
            (!texto || `${fila.insumo?.nombre ?? ''} ${fila.insumo?.sku ?? ''}`.toLowerCase().includes(texto))
            && (!filtroSemaforo.value || semaforo(fila).clave === filtroSemaforo.value));

        if (visibles.length === 0) {
            const mensaje = existencias.length ? 'Ningún insumo coincide con el filtro.' : 'Esta sucursal no tiene insumos en inventario.';
            tabla.innerHTML = `<tr><td colspan="6" class="text-center py-4">${mensaje}</td></tr>`;
            return;
        }

        tabla.innerHTML = visibles.map((fila) => {
            const estado = semaforo(fila);
            const unidad = fila.insumo?.unidad_medida?.abreviatura ?? '';

            return `
                <tr>
                    <td>${Zafiro.escaparHtml(fila.insumo?.nombre)}</td>
                    <td class="text-end">${Zafiro.cantidad(fila.stock_actual)} ${Zafiro.escaparHtml(unidad)}</td>
                    <td class="text-end">${Zafiro.cantidad(fila.stock_minimo)}</td>
                    <td><span class="tl-chip ${estado.clase}">${estado.texto}</span></td>
                    <td>${Zafiro.escaparHtml(fila.ubicacion)}</td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-suave" data-editar="${fila.id}" title="Editar mínimo y ubicación" aria-label="Editar"><i class="bi bi-pencil"></i></button>
                    </td>
                </tr>`;
        }).join('');
    }

    function pintarPorVencer(lotes) {
        document.getElementById('kpiVencer').textContent = lotes.length;

        if (lotes.length === 0) {
            listaPorVencer.innerHTML = '<li class="list-group-item bg-transparent">No hay lotes por vencer.</li>';
            return;
        }

        const hoy = new Date();
        hoy.setHours(0, 0, 0, 0);

        listaPorVencer.innerHTML = lotes.map((lote) => {
            // fecha_vencimiento llega como "2026-11-30" o "2026-11-30T00:00:00.000000Z"
            const fecha = new Date(`${String(lote.fecha_vencimiento).slice(0, 10)}T00:00:00`);
            const dias = Math.round((fecha - hoy) / 86400000);

            return `
                <li class="list-group-item bg-transparent">
                    <div class="d-flex justify-content-between align-items-center">
                        <strong>${Zafiro.escaparHtml(lote.insumo?.nombre)}</strong>
                        <span class="tl-chip tl-chip-amarillo">${dias === 0 ? 'Hoy' : `${dias} día(s)`}</span>
                    </div>
                    <div class="small">
                        ${Zafiro.escaparHtml(lote.codigo_lote)} · ${Zafiro.cantidad(lote.cantidad_disponible)} disponibles · vence ${fecha.toLocaleDateString('es-HN')}
                    </div>
                </li>`;
        }).join('');
    }

    function pintarVencidos(lotes) {
        if (lotes.length === 0) {
            listaVencidos.innerHTML = '<li class="list-group-item bg-transparent">No hay lotes vencidos.</li>';
            return;
        }

        listaVencidos.innerHTML = lotes.map((lote) => `
            <li class="list-group-item bg-transparent">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <strong>${Zafiro.escaparHtml(lote.insumo?.nombre)}</strong>
                        <div class="small">
                            ${Zafiro.escaparHtml(lote.codigo_lote)} · ${Zafiro.cantidad(lote.cantidad_disponible)} ${Zafiro.escaparHtml(lote.insumo?.unidad_medida?.abreviatura ?? '')}
                            · venció ${String(lote.fecha_vencimiento).slice(0, 10)}
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-suave" data-merma="${lote.id}">Pasar a merma</button>
                </div>
            </li>`).join('');
    }

    listaVencidos.addEventListener('click', async (evento) => {
        const boton = evento.target.closest('button[data-merma]');
        if (!boton || !confirm('¿Dar de baja todo lo disponible de este lote como merma?')) {
            return;
        }

        boton.disabled = true;
        try {
            const urlMerma = listaVencidos.dataset.merma.replace('/0/', `/${boton.dataset.merma}/`);
            const respuesta = await Zafiro.enviarJson(urlMerma, 'POST');
            Zafiro.mostrarAlerta(respuesta.mensaje);
            cargar();
        } catch (error) {
            Zafiro.mostrarAlerta(error.mensaje, 'danger');
            boton.disabled = false;
        }
    });

    tabla.addEventListener('click', (evento) => {
        const editar = evento.target.closest('[data-editar]');
        if (!editar) {
            return;
        }

        const fila = existencias.find((e) => String(e.id) === editar.dataset.editar);
        Zafiro.limpiarErrores(form);
        form.dataset.id = fila.id;
        document.getElementById('tituloModalInventario').textContent = fila.insumo?.nombre ?? 'Editar inventario';
        document.getElementById('existenciaModal').textContent =
            `Existencia actual: ${Zafiro.cantidad(fila.stock_actual)} ${fila.insumo?.unidad_medida?.abreviatura ?? ''}`;
        form.stock_minimo.value = Number(fila.stock_minimo);
        form.ubicacion.value = fila.ubicacion ?? '';
        modal.show();
    });

    form.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        Zafiro.limpiarErrores(form);

        try {
            const respuesta = await Zafiro.enviarJson(`${url}/${form.dataset.id}`, 'PATCH', {
                stock_minimo: form.stock_minimo.value,
                ubicacion: form.ubicacion.value,
            });
            modal.hide();
            Zafiro.mostrarAlerta(respuesta.mensaje);
            cargar();
        } catch (error) {
            if (error.estado === 422) {
                Zafiro.mostrarErrores(form, error.errors);
            } else {
                Zafiro.mostrarAlerta(error.mensaje, 'danger');
            }
        }
    });

    filtroBuscar.addEventListener('input', pintarExistencias);
    filtroSemaforo.addEventListener('change', pintarExistencias);
    selectTienda.addEventListener('change', cargar);
    cargar();
});
