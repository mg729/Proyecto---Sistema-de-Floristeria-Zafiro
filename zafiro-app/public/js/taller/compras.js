/**
 * I5 - Compras de insumos: lista con filtros, nueva compra con varias líneas,
 * y botones para recibir (crea lotes) o anular una compra en borrador.
 */
document.addEventListener('DOMContentLoaded', () => {
    const tabla = document.getElementById('tablaCompras');
    const filtroTienda = document.getElementById('filtroTienda');
    const filtroBuscar = document.getElementById('filtroBuscar');
    const filtroEstado = document.getElementById('filtroEstado');
    const form = document.getElementById('formCompra');
    const lineas = document.getElementById('lineas');
    const plantilla = document.getElementById('plantillaLinea');
    const modal = new bootstrap.Modal(document.getElementById('modalCompra'));
    const chips = { borrador: 'tl-chip-amarillo', recibida: 'tl-chip-verde', anulada: 'tl-chip-gris' };
    // En la BD el estado se llama "borrador"; en pantalla se muestra este texto
    const nombres = { borrador: 'Por recibir', recibida: 'Recibida', anulada: 'Anulada' };

    async function cargar() {
        const parametros = new URLSearchParams();
        if (filtroTienda.value) parametros.set('tienda_id', filtroTienda.value);
        if (filtroEstado.value) parametros.set('estado', filtroEstado.value);
        if (filtroBuscar.value.trim()) parametros.set('buscar', filtroBuscar.value.trim());

        try {
            const respuesta = await Zafiro.enviarJson(`${tabla.dataset.url}?${parametros}`);
            pintar(respuesta.datos);
        } catch (error) {
            Zafiro.mostrarAlerta(error.mensaje, 'danger');
        }
    }

    function pintar(compras) {
        if (compras.length === 0) {
            tabla.innerHTML = '<tr><td colspan="9" class="text-center py-4">No hay compras con este filtro.</td></tr>';
            return;
        }

        tabla.innerHTML = compras.map((c) => {
            const insumos = c.detalles.map((d) =>
                `${Zafiro.escaparHtml(d.insumo?.nombre)} × ${Zafiro.cantidad(d.cantidad)} ${Zafiro.escaparHtml(d.insumo?.unidad_medida?.abreviatura ?? '')}`).join('<br>');
            const acciones = c.estado === 'borrador'
                ? `<button type="button" class="btn btn-sm btn-primary" data-estado="recibida" data-id="${c.id}">Recibir</button>
                   <button type="button" class="btn btn-sm btn-suave" data-estado="anulada" data-id="${c.id}">Anular</button>`
                : '';

            return `
                <tr>
                    <td>${c.id}</td>
                    <td>${String(c.fecha_compra).slice(0, 10)}</td>
                    <td>${Zafiro.escaparHtml(c.tienda?.codigo)}</td>
                    <td>${Zafiro.escaparHtml(c.proveedor?.nombre)}</td>
                    <td>${Zafiro.escaparHtml(c.numero_documento ?? '—')}</td>
                    <td class="small">${insumos}</td>
                    <td class="text-end">${Zafiro.dinero(c.total)}</td>
                    <td><span class="tl-chip ${chips[c.estado] ?? ''}">${nombres[c.estado] ?? Zafiro.escaparHtml(c.estado)}</span></td>
                    <td class="text-end text-nowrap">${acciones}</td>
                </tr>`;
        }).join('');
    }

    // Cada línea se llama lineas.0.cantidad, lineas.1.cantidad… para que los errores del servidor caigan en su campo
    function renumerar() {
        lineas.querySelectorAll('[data-linea]').forEach((fila, i) => {
            fila.querySelectorAll('[data-campo]').forEach((campo) => {
                campo.name = `lineas.${i}.${campo.dataset.campo}`;
            });
        });
        calcularSubtotal();
    }

    function agregarLinea() {
        lineas.append(plantilla.content.cloneNode(true));
        renumerar();
    }

    function calcularSubtotal() {
        const subtotal = [...lineas.querySelectorAll('[data-linea]')].reduce((suma, fila) =>
            suma + Number(fila.querySelector('[data-campo="cantidad"]').value) * Number(fila.querySelector('[data-campo="costo_unitario"]').value), 0);
        document.getElementById('compraSubtotal').textContent = Zafiro.dinero(subtotal);
    }

    function datosDelFormulario() {
        return {
            tienda_id: form.tienda_id.value,
            proveedor_id: form.proveedor_id.value,
            numero_documento: form.numero_documento.value,
            fecha_compra: form.fecha_compra.value,
            observaciones: form.observaciones.value,
            lineas: [...lineas.querySelectorAll('[data-linea]')].map((fila) => ({
                insumo_id: fila.querySelector('[data-campo="insumo_id"]').value,
                cantidad: fila.querySelector('[data-campo="cantidad"]').value,
                costo_unitario: fila.querySelector('[data-campo="costo_unitario"]').value,
            })),
        };
    }

    document.getElementById('btnNuevaCompra').addEventListener('click', () => {
        form.reset();
        Zafiro.limpiarErrores(form);
        lineas.innerHTML = '';
        agregarLinea();
        form.fecha_compra.value = new Date().toLocaleDateString('en-CA');   // hoy en formato AAAA-MM-DD
        modal.show();
    });

    document.getElementById('btnAgregarLinea').addEventListener('click', agregarLinea);

    lineas.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-quitar]') && lineas.children.length > 1) {
            evento.target.closest('[data-linea]').remove();
            renumerar();
        }
    });
    lineas.addEventListener('input', calcularSubtotal);
    lineas.addEventListener('change', (evento) => {
        if (evento.target.dataset.campo !== 'insumo_id') return;
        const costo = evento.target.selectedOptions[0]?.dataset.costo;
        const campoCosto = evento.target.closest('[data-linea]').querySelector('[data-campo="costo_unitario"]');
        if (costo && !campoCosto.value) {
            campoCosto.value = costo;
            calcularSubtotal();
        }
    });

    form.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        Zafiro.limpiarErrores(form);

        try {
            const respuesta = await Zafiro.enviarJson(tabla.dataset.url, 'POST', datosDelFormulario());
            modal.hide();
            Zafiro.mostrarAlerta(respuesta.mensaje);
            cargar();
        } catch (error) {
            if (error.estado === 422) {
                Zafiro.mostrarErrores(form, error.errors);
                if (error.errors.lineas) Zafiro.mostrarAlerta(error.errors.lineas[0], 'danger');
            } else {
                Zafiro.mostrarAlerta(error.mensaje, 'danger');
            }
        }
    });

    tabla.addEventListener('click', async (evento) => {
        const boton = evento.target.closest('button[data-estado]');
        const textos = { recibida: '¿Recibir esta compra? Se crearán los lotes y subirá el inventario.', anulada: '¿Anular esta compra?' };
        if (!boton || !confirm(textos[boton.dataset.estado])) {
            return;
        }

        boton.disabled = true;
        try {
            const url = tabla.dataset.estado.replace('/0/', `/${boton.dataset.id}/`);
            const respuesta = await Zafiro.enviarJson(url, 'PATCH', { estado: boton.dataset.estado });
            Zafiro.mostrarAlerta(respuesta.mensaje);
            cargar();
        } catch (error) {
            Zafiro.mostrarAlerta(error.mensaje, 'danger');
            boton.disabled = false;
        }
    });

    filtroBuscar.addEventListener('input', Zafiro.esperar(cargar));   // espera a que deje de escribir
    filtroTienda.addEventListener('change', cargar);
    filtroEstado.addEventListener('change', cargar);
    cargar();
});
