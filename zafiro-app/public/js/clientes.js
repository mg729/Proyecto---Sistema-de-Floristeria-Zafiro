document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('clientes');
    const url = contenedor.dataset.url;

    const cuerpoTabla = document.querySelector('#tabla-clientes tbody');
    const paginacion = document.getElementById('paginacion');
    const resumen = document.getElementById('resumen');
    const alerta = document.getElementById('alerta-clientes');

    const filtroBuscar = document.getElementById('filtro-buscar');
    const filtroEstado = document.getElementById('filtro-estado');
    const filtroOrden = document.getElementById('filtro-orden');
    const botonLimpiar = document.getElementById('btn-limpiar');

    const modalEstado = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEstado'));
    const textoEstado = document.getElementById('texto-estado');
    const botonConfirmar = document.getElementById('btn-confirmar-estado');

    const dinero = new Intl.NumberFormat('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    let paginaActual = 1;
    let clienteEstado = null;
    let espera;
    let peticion = 0;

    function escapar(texto) {
        const reemplazos = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(texto ?? '').replace(/[&<>"']/g, (caracter) => reemplazos[caracter]);
    }

    function mostrarAlerta(tipo, mensaje) {
        alerta.innerHTML = `<div class="zf-alerta zf-alerta--${tipo}" role="alert">${escapar(mensaje)}</div>`;
        clearTimeout(alerta.temporizador);
        alerta.temporizador = setTimeout(() => (alerta.innerHTML = ''), 4500);
    }

    function avatar(cliente) {
        const contenido = cliente.foto
            ? `<img src="${escapar(cliente.foto)}" alt="" loading="lazy">`
            : escapar(`${cliente.nombre.charAt(0)}${cliente.apellido.charAt(0)}`.toUpperCase());
        return `<span class="emp-avatar cli-avatar">${contenido}</span>`;
    }

    function filaCliente(cliente) {
        const nombre = `${cliente.nombre} ${cliente.apellido}`;

        return `
            <tr class="${cliente.activo ? '' : 'emp-fila-inactiva'}">
                <td>
                    <div class="emp-persona cli-persona">
                        ${avatar(cliente)}
                        <div>
                            <strong>${escapar(nombre)}</strong>
                            <span class="emp-correo">${escapar(cliente.email)}</span>
                        </div>
                    </div>
                </td>
                <td class="emp-nowrap">
                    ${cliente.telefono ? escapar(cliente.telefono) : '<span class="text-muted">Sin teléfono</span>'}
                    <span class="emp-correo">Desde ${escapar(cliente.registrado)}</span>
                </td>
                <td class="emp-nowrap">
                    ${cliente.rtn ? 'Con RTN' : '<span class="text-muted">Consumidor final</span>'}
                    ${cliente.rtn ? `<span class="emp-correo">${escapar(cliente.rtn)}</span>` : ''}
                </td>
                <td class="emp-nowrap">
                    <strong>${cliente.pedidos} ${cliente.pedidos === 1 ? 'pedido' : 'pedidos'}</strong>
                    <span class="emp-correo">L ${dinero.format(cliente.total_comprado)}</span>
                    ${cliente.frecuente ? '<span class="cli-frecuente"><i class="bi bi-star-fill"></i> Frecuente</span>' : ''}
                </td>
                <td class="emp-nowrap"><span class="emp-estado emp-estado--${cliente.activo ? 'activo' : 'inactivo'}">${cliente.activo ? 'Activo' : 'Inactivo'}</span></td>
                <td>
                    <div class="emp-acciones">
                        <button type="button" class="emp-accion emp-accion--${cliente.activo ? 'desactivar' : 'activar'}"
                            data-estado="${cliente.id}" data-nombre="${escapar(nombre)}" data-activo="${cliente.activo ? 1 : 0}">
                            <i class="bi bi-${cliente.activo ? 'slash-circle' : 'check-circle'}"></i> ${cliente.activo ? 'Desactivar' : 'Activar'}
                        </button>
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
        const numero = ++peticion;
        paginaActual = pagina;

        const parametros = new URLSearchParams({ page: pagina, orden: filtroOrden.value });
        if (filtroBuscar.value.trim()) parametros.set('buscar', filtroBuscar.value.trim());
        if (filtroEstado.value) parametros.set('activo', filtroEstado.value);

        [filtroEstado, filtroOrden].forEach((filtro) => filtro.classList.toggle('emp-filtro-activo', filtro === filtroOrden ? filtro.value !== 'recientes' : filtro.value !== ''));
        botonLimpiar.hidden = !filtroBuscar.value.trim() && !filtroEstado.value && filtroOrden.value === 'recientes';
        cuerpoTabla.style.opacity = '0.5';

        try {
            const datos = await zafiroFetch.get(`${url}?${parametros}`);
            if (numero !== peticion) return;

            cuerpoTabla.innerHTML = datos.clientes.length
                ? datos.clientes.map(filaCliente).join('')
                : '<tr><td colspan="6" class="text-center text-muted py-4">No hay clientes con esos filtros.</td></tr>';

            resumen.textContent = datos.total === 1 ? '1 cliente' : `${datos.total} clientes`;
            pintarPaginacion(datos.pagina, datos.ultima_pagina);
        } catch (error) {
            if (numero !== peticion) return;
            cuerpoTabla.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No se pudo cargar la lista de clientes.</td></tr>';
            resumen.textContent = '';
            paginacion.innerHTML = '';
        } finally {
            if (numero === peticion) cuerpoTabla.style.opacity = '';
        }
    }

    function abrirEstado(boton) {
        clienteEstado = boton.dataset.estado;
        const activo = boton.dataset.activo === '1';

        textoEstado.textContent = activo
            ? `¿Desactivar a ${boton.dataset.nombre}? No podrá iniciar sesión ni comprar, pero sus pedidos y facturas se conservan.`
            : `¿Activar a ${boton.dataset.nombre}? Podrá volver a iniciar sesión y comprar.`;
        botonConfirmar.textContent = activo ? 'Desactivar' : 'Activar';
        modalEstado.show();
    }

    botonConfirmar.addEventListener('click', async () => {
        botonConfirmar.disabled = true;

        try {
            const respuesta = await zafiroFetch.patch(`${url}/${clienteEstado}/estado`);
            mostrarAlerta('exito', respuesta.mensaje);
            cargar(paginaActual);
        } catch (error) {
            mostrarAlerta('advertencia', error.datos?.mensaje ?? 'No se pudo cambiar el acceso del cliente.');
        } finally {
            botonConfirmar.disabled = false;
            modalEstado.hide();
        }
    });

    filtroBuscar.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(() => cargar(1), 300);
    });

    [filtroEstado, filtroOrden].forEach((filtro) => filtro.addEventListener('change', () => cargar(1)));

    botonLimpiar.addEventListener('click', () => {
        filtroBuscar.value = '';
        filtroEstado.value = '';
        filtroOrden.value = 'recientes';
        cargar(1);
    });

    paginacion.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-pagina]');
        if (boton && !boton.disabled) cargar(Number(boton.dataset.pagina));
    });

    cuerpoTabla.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-estado]');
        if (boton) abrirEstado(boton);
    });

    cargar(1);
});