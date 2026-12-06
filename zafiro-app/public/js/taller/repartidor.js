/**
 * I5 - Panel del repartidor: entregas a domicilio desde la base.
 * Por salir (pagados), En ruta y Entregadas recientes. Se actualiza solo cada minuto.
 */
document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('entregas');
    const url = contenedor.dataset.url;
    const filtroTienda = document.getElementById('filtroTienda');   // no existe para el repartidor
    const filtroBuscar = document.getElementById('filtroBuscar');
    const formEntrega = document.getElementById('formEntrega');
    const modalEntrega = new bootstrap.Modal(document.getElementById('modalEntrega'));

    // Las direcciones vienen con un 0 en lugar del número de la entrega
    const direccion = (plantilla, id) => plantilla.replace('/0/', `/${id}/`);
    const secciones = ['por_salir', 'en_ruta', 'entregadas'];
    const vacios = {
        por_salir: 'No hay pedidos pagados esperando salir.',
        en_ruta: 'No hay entregas en ruta.',
        entregadas: 'Todavía no hay entregas.',
    };

    async function cargar() {
        const parametros = new URLSearchParams();
        if (filtroTienda?.value) {
            parametros.set('tienda', filtroTienda.value);
        }
        if (filtroBuscar.value.trim()) {
            parametros.set('buscar', filtroBuscar.value.trim());
        }

        try {
            const respuesta = await Zafiro.enviarJson(`${url}?${parametros}`);
            secciones.forEach((clave) => pintarSeccion(clave, respuesta.datos[clave] ?? []));
        } catch (error) {
            Zafiro.mostrarAlerta(error.mensaje, 'danger');
        }
    }

    function pintarSeccion(clave, entregas) {
        document.getElementById(`contador-${clave}`).textContent = entregas.length;
        const seccion = document.getElementById(`seccion-${clave}`);

        if (entregas.length === 0) {
            seccion.innerHTML = `<div class="col-12"><p class="tl-vacio">${vacios[clave]}</p></div>`;
            return;
        }

        seccion.innerHTML = entregas.map((e) => tarjeta(e, clave)).join('');
    }

    function tarjeta(e, clave) {
        const chipEstado = {
            por_salir: e.cobrar ? '' : '<span class="tl-chip tl-chip-verde">Pagado</span>',
            en_ruta: '<span class="tl-chip tl-chip-amarillo">En ruta</span>',
            entregadas: '<span class="tl-chip">Entregado</span>',
        }[clave];
        // Efectivo contra entrega: el repartidor debe cobrar este monto al entregar
        const cobrar = e.cobrar ? `<span class="tl-chip tl-chip-rojo"><i class="bi bi-cash"></i> Cobrar ${Zafiro.dinero(e.cobrar)}</span>` : '';
        const sorpresa = e.sorpresa ? '<span class="tl-chip tl-chip-rojo"><i class="bi bi-gift"></i> Sorpresa</span>' : '';
        const repartidor = e.repartidor
            ? `<p class="small"><i class="bi bi-person"></i> ${Zafiro.escaparHtml(e.repartidor)}</p>`
            : '<p class="small"><i class="bi bi-person"></i> Sin repartidor asignado</p>';
        const tiempos = [
            e.salida ? `<p class="small"><i class="bi bi-truck"></i> Salió: ${Zafiro.escaparHtml(e.salida)}</p>` : '',
            e.entregado_texto ? `<p class="small"><i class="bi bi-check2-circle"></i> Entregado: ${Zafiro.escaparHtml(e.entregado_texto)}${e.recibido_por ? ` · recibió ${Zafiro.escaparHtml(e.recibido_por)}` : ''}</p>` : '',
        ].join('');

        return `
            <div class="col-12 col-md-6 col-xl-4">
                <article class="tl-tarjeta h-100 mb-0">
                    <div class="d-flex gap-2 align-items-center">
                        <div class="tl-foto"><i class="bi bi-box-seam"></i></div>
                        <div>
                            <h3>${Zafiro.escaparHtml(e.pedido)}</h3>
                            <p>${Zafiro.escaparHtml(e.destinatario)}</p>
                        </div>
                    </div>
                    <span class="tl-chip">${Zafiro.escaparHtml(e.entrega)}</span>
                    ${chipEstado}
                    ${cobrar}
                    ${sorpresa}
                    <p class="tl-descripcion">${Zafiro.escaparHtml(e.descripcion)}</p>
                    <p class="small"><i class="bi bi-geo-alt"></i> ${Zafiro.escaparHtml(e.direccion ?? 'Sin dirección')}${e.zona ? ` (${Zafiro.escaparHtml(e.zona)})` : ''}</p>
                    ${e.referencias ? `<p class="small"><i class="bi bi-signpost"></i> ${Zafiro.escaparHtml(e.referencias)}</p>` : ''}
                    <p class="small"><i class="bi bi-telephone"></i> ${Zafiro.escaparHtml(e.telefono)}</p>
                    ${repartidor}
                    ${tiempos}
                    ${boton(e, clave)}
                </article>
            </div>`;
    }

    // Por salir → "Salir a ruta"; En ruta → "Marcar entregado"
    function boton(e, clave) {
        if (!e.puede_mover) {
            return '';
        }
        if (clave === 'por_salir') {
            return `<button type="button" class="btn btn-primary w-100 mt-2" data-accion="salida" data-id="${e.entrega_id}"><i class="bi bi-truck"></i> Salir a ruta</button>`;
        }
        if (clave === 'en_ruta') {
            return `<button type="button" class="btn btn-primary w-100 mt-2" data-accion="confirmar" data-id="${e.entrega_id}" data-pedido="${Zafiro.escaparHtml(e.pedido)}"><i class="bi bi-camera"></i> Marcar entregado</button>`;
        }
        return '';
    }

    contenedor.addEventListener('click', async (evento) => {
        const boton = evento.target.closest('button[data-accion]');
        if (!boton) {
            return;
        }

        if (boton.dataset.accion === 'confirmar') {
            formEntrega.reset();
            Zafiro.limpiarErrores(formEntrega);
            formEntrega.dataset.id = boton.dataset.id;
            document.getElementById('tituloEntrega').textContent = `Confirmar entrega · ${boton.dataset.pedido}`;
            modalEntrega.show();
            return;
        }

        if (!confirm('¿Salir a ruta con este pedido?')) {
            return;
        }

        boton.disabled = true;
        try {
            const respuesta = await Zafiro.enviarJson(direccion(contenedor.dataset.salida, boton.dataset.id), 'PATCH');
            Zafiro.mostrarAlerta(respuesta.mensaje);
            cargar();
        } catch (error) {
            Zafiro.mostrarAlerta(error.mensaje, 'danger');
            boton.disabled = false;
        }
    });

    // La foto va en FormData, por eso es POST (PHP no lee archivos en PATCH)
    formEntrega.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        Zafiro.limpiarErrores(formEntrega);

        // Aviso inmediato; el servidor vuelve a revisar los 4 candados
        const foto = formEntrega.foto_evidencia.files[0];
        if (foto && (!['image/jpeg', 'image/png', 'image/webp'].includes(foto.type) || foto.size > 4 * 1024 * 1024)) {
            Zafiro.mostrarErrores(formEntrega, { foto_evidencia: ['Solo se permiten imágenes JPG, PNG o WEBP de máximo 4 MB.'] });
            return;
        }

        const enviar = formEntrega.querySelector('[type="submit"]');
        enviar.disabled = true;
        try {
            const respuesta = await Zafiro.enviarJson(
                direccion(contenedor.dataset.confirmacion, formEntrega.dataset.id),
                'POST',
                new FormData(formEntrega)
            );
            modalEntrega.hide();
            Zafiro.mostrarAlerta(respuesta.mensaje);
            cargar();
        } catch (error) {
            if (error.estado === 422) {
                Zafiro.mostrarErrores(formEntrega, error.errors);
            } else {
                Zafiro.mostrarAlerta(error.mensaje, 'danger');
            }
        } finally {
            enviar.disabled = false;
        }
    });

    filtroBuscar.addEventListener('input', Zafiro.esperar(cargar));
    filtroTienda?.addEventListener('change', cargar);
    document.getElementById('btnActualizar').addEventListener('click', cargar);

    cargar();
    setInterval(cargar, 60000);   // se actualiza solo cada minuto
});
