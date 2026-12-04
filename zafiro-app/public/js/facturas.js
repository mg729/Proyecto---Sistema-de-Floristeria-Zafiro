document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('facturas');
    const url = contenedor.dataset.url;
    const urlVer = contenedor.dataset.urlVer;

    const cuerpoTabla = document.querySelector('#tabla-facturas tbody');
    const paginacion = document.getElementById('paginacion');
    const resumen = document.getElementById('resumen');
    const alerta = document.getElementById('alerta-facturas');

    const filtros = {
        buscar: document.getElementById('filtro-buscar'),
        desde: document.getElementById('filtro-desde'),
        hasta: document.getElementById('filtro-hasta'),
        tienda_id: document.getElementById('filtro-tienda'),
        estado: document.getElementById('filtro-estado'),
    };
    const botonLimpiar = document.getElementById('btn-limpiar');

    const modalAnular = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAnular'));
    const formAnular = document.getElementById('form-anular');
    const textoAnular = document.getElementById('texto-anular');
    const campoMotivo = document.getElementById('campo-motivo');
    const errorMotivo = formAnular.querySelector('[data-error="motivo"]');
    const botonAnular = document.getElementById('btn-anular');

    let paginaActual = 1;
    let facturaAnulando = null;
    let espera;

    const dinero = new Intl.NumberFormat('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function escapar(texto) {
        const reemplazos = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(texto ?? '').replace(/[&<>"']/g, (caracter) => reemplazos[caracter]);
    }

    function formatoFecha(fechaHora) {
        const [fecha, hora] = fechaHora.split(' ');
        const [anio, mes, dia] = fecha.split('-');
        return `${dia}/${mes}/${anio} <span class="emp-correo">${hora.slice(0, 5)}</span>`;
    }

    function mostrarAlerta(tipo, mensaje) {
        alerta.innerHTML = `<div class="zf-alerta zf-alerta--${tipo}" role="alert">${escapar(mensaje)}</div>`;
        clearTimeout(alerta.temporizador);
        alerta.temporizador = setTimeout(() => (alerta.innerHTML = ''), 4500);
    }

    function filaFactura(factura) {
        const emitida = factura.estado === 'emitida';

        return `
            <tr class="${emitida ? '' : 'emp-fila-inactiva'}">
                <td class="emp-nowrap"><strong>${escapar(factura.numero_factura)}</strong></td>
                <td class="emp-nowrap">${formatoFecha(factura.fecha_emision)}</td>
                <td>
                    ${escapar(factura.cliente_nombre)}
                    <span class="emp-correo">${factura.cliente_rtn ? `RTN ${escapar(factura.cliente_rtn)}` : 'Consumidor final'}</span>
                </td>
                <td>${escapar(factura.tienda.replace('Zafiro ', ''))}</td>
                <td class="emp-nowrap">L ${dinero.format(factura.total)}</td>
                <td class="emp-nowrap"><span class="emp-estado emp-estado--${emitida ? 'activo' : 'inactivo'}">${emitida ? 'Emitida' : 'Anulada'}</span></td>
                <td>
                    <div class="emp-acciones">
                        <a class="emp-accion emp-accion--editar text-decoration-none" href="${urlVer}/${factura.id}" target="_blank">
                            <i class="bi bi-eye"></i> Ver
                        </a>
                        ${emitida ? `<button type="button" class="emp-accion emp-accion--desactivar" data-anular="${factura.id}" data-numero="${escapar(factura.numero_factura)}">
                            <i class="bi bi-x-octagon"></i> Anular
                        </button>` : ''}
                    </div>
                </td>
            </tr>`;
    }

    function numerosVisibles(pagina, ultima) {
        const numeros = [];

        for (let numero = 1; numero <= ultima; numero++) {
            if (Math.abs(numero - pagina) <= 1 || numero === 1 || numero === ultima) {
                numeros.push(numero);
            } else if (numeros[numeros.length - 1] !== '...') {
                numeros.push('...');
            }
        }

        return numeros;
    }

    function pintarPaginacion(pagina, ultima) {
        if (ultima <= 1) {
            paginacion.innerHTML = '';
            return;
        }

        const numeros = numerosVisibles(pagina, ultima).map((numero) => numero === '...'
            ? '<li><span class="emp-puntos">…</span></li>'
            : `<li><button type="button" class="emp-pagina ${numero === pagina ? 'activa' : ''}" data-pagina="${numero}">${numero}</button></li>`);

        paginacion.innerHTML = `
            <li><button type="button" class="emp-pagina" data-pagina="${pagina - 1}" ${pagina === 1 ? 'disabled' : ''} aria-label="Página anterior"><i class="bi bi-chevron-left"></i></button></li>
            ${numeros.join('')}
            <li><button type="button" class="emp-pagina" data-pagina="${pagina + 1}" ${pagina === ultima ? 'disabled' : ''} aria-label="Página siguiente"><i class="bi bi-chevron-right"></i></button></li>`;
    }

    async function cargar(pagina = 1) {
        paginaActual = pagina;

        const parametros = new URLSearchParams({ page: pagina });
        Object.entries(filtros).forEach(([nombre, campo]) => {
            if (campo.value.trim()) parametros.set(nombre, campo.value.trim());
        });

        [filtros.tienda_id, filtros.estado].forEach((campo) => campo.classList.toggle('emp-filtro-activo', campo.value !== ''));
        botonLimpiar.hidden = parametros.size === 1;

        try {
            const datos = await zafiroFetch.get(`${url}?${parametros}`);

            cuerpoTabla.innerHTML = datos.facturas.length
                ? datos.facturas.map(filaFactura).join('')
                : '<tr><td colspan="7" class="text-center text-muted py-4">No hay facturas con esos filtros.</td></tr>';

            resumen.textContent = `${datos.total} ${datos.total === 1 ? 'factura' : 'facturas'} · Total facturado L ${dinero.format(datos.total_facturado)}`;
            pintarPaginacion(datos.pagina, datos.ultima_pagina);
        } catch (error) {
            const errores = error.estado === 422 ? Object.values(error.datos?.errors ?? {}) : [];
            const mensaje = errores.length ? errores[0][0] : 'No se pudo cargar el historial.';
            cuerpoTabla.innerHTML = `<tr><td colspan="7" class="text-center text-muted py-4">${escapar(mensaje)}</td></tr>`;
            resumen.textContent = '';
            paginacion.innerHTML = '';
        }
    }

    function abrirAnular(boton) {
        facturaAnulando = boton.dataset.anular;
        formAnular.reset();
        campoMotivo.classList.remove('is-invalid');
        errorMotivo.textContent = '';
        textoAnular.textContent = `¿Anular la factura ${boton.dataset.numero}? Esta acción no se puede deshacer.`;
        modalAnular.show();
    }

    formAnular.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        campoMotivo.classList.remove('is-invalid');
        botonAnular.disabled = true;
        botonAnular.querySelector('.spinner-border').classList.remove('d-none');

        try {
            const respuesta = await zafiroFetch.patch(`${url}/${facturaAnulando}/anular`, { motivo: campoMotivo.value });
            modalAnular.hide();
            mostrarAlerta('exito', respuesta.mensaje);
            cargar(paginaActual);
        } catch (error) {
            if (error.estado === 422 && error.datos?.errors?.motivo) {
                campoMotivo.classList.add('is-invalid');
                errorMotivo.textContent = error.datos.errors.motivo[0];
            } else {
                modalAnular.hide();
                mostrarAlerta('advertencia', error.datos?.mensaje ?? 'No se pudo anular la factura.');
            }
        } finally {
            botonAnular.disabled = false;
            botonAnular.querySelector('.spinner-border').classList.add('d-none');
        }
    });

    filtros.buscar.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(() => cargar(1), 350);
    });

    [filtros.desde, filtros.hasta, filtros.tienda_id, filtros.estado].forEach((campo) => campo.addEventListener('change', () => cargar(1)));

    botonLimpiar.addEventListener('click', () => {
        Object.values(filtros).forEach((campo) => (campo.value = ''));
        cargar(1);
    });

    paginacion.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-pagina]');
        if (boton && !boton.disabled) cargar(Number(boton.dataset.pagina));
    });

    cuerpoTabla.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-anular]');
        if (boton) abrirAnular(boton);
    });

    cargar(1);
});