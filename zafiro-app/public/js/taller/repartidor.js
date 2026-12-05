/**
 * I5 - Panel del repartidor: entregas a domicilio desde la base.
 * Por salir (pagados), En ruta y Entregadas recientes. Se actualiza solo cada minuto.
 */
document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('entregas');
    const url = contenedor.dataset.url;
    const filtroTienda = document.getElementById('filtroTienda');   // no existe para el repartidor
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
            por_salir: '<span class="tl-chip tl-chip-verde">Pagado</span>',
            en_ruta: '<span class="tl-chip tl-chip-amarillo">En ruta</span>',
            entregadas: '<span class="tl-chip">Entregado</span>',
        }[clave];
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
                    ${sorpresa}
                    <p class="tl-descripcion">${Zafiro.escaparHtml(e.descripcion)}</p>
                    <p class="small"><i class="bi bi-geo-alt"></i> ${Zafiro.escaparHtml(e.direccion ?? 'Sin dirección')}${e.zona ? ` (${Zafiro.escaparHtml(e.zona)})` : ''}</p>
                    ${e.referencias ? `<p class="small"><i class="bi bi-signpost"></i> ${Zafiro.escaparHtml(e.referencias)}</p>` : ''}
                    <p class="small"><i class="bi bi-telephone"></i> ${Zafiro.escaparHtml(e.telefono)}</p>
                    ${repartidor}
                    ${tiempos}
                </article>
            </div>`;
    }

    filtroTienda?.addEventListener('change', cargar);
    document.getElementById('btnActualizar').addEventListener('click', cargar);

    cargar();
    setInterval(cargar, 60000);   // se actualiza solo cada minuto
});
