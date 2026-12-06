document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('proveedores');
    const urlListar = contenedor.dataset.urlListar;
    const urlBase = contenedor.dataset.urlBase;

    const cuerpoTabla = document.querySelector('#tabla-proveedores tbody');
    const paginacion = document.getElementById('paginacion');
    const resumenPaginas = document.getElementById('resumen-paginas');
    const alerta = document.getElementById('alerta-proveedores');

    const filtroBuscar = document.getElementById('filtro-buscar');
    const filtroEstado = document.getElementById('filtro-estado');
    const botonLimpiar = document.getElementById('btn-limpiar');

    const modalProveedor = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalProveedor'));
    const tituloModal = document.getElementById('modalProveedorTitulo');
    const formulario = document.getElementById('form-proveedor');
    const botonGuardar = document.getElementById('btn-guardar');

    const modalEstado = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEstado'));
    const textoEstado = document.getElementById('texto-estado');
    const botonConfirmarEstado = document.getElementById('btn-confirmar-estado');

    let paginaActual = 1;
    let proveedorEditando = null;
    let proveedorEstado = null;
    let espera;

    function escapar(texto) {
        const reemplazos = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(texto ?? '').replace(/[&<>"']/g, (caracter) => reemplazos[caracter]);
    }

    function iniciales(nombre) {
        const partes = String(nombre || '').trim().split(/\s+/).filter(Boolean);
        return ((partes[0]?.[0] || '') + (partes[1]?.[0] || partes[0]?.[1] || '?')).toUpperCase();
    }

    function mostrarAlerta(tipo, mensaje) {
        alerta.innerHTML = `<div class="zf-alerta zf-alerta--${tipo}" role="alert">${escapar(mensaje)}</div>`;
        clearTimeout(alerta.temporizador);
        alerta.temporizador = setTimeout(() => (alerta.innerHTML = ''), 4500);
    }

    function filaProveedor(proveedor) {
        const botonEstado = proveedor.activo
            ? '<i class="bi bi-slash-circle"></i> Desactivar'
            : '<i class="bi bi-check-circle"></i> Activar';
        const contacto = proveedor.contacto ? escapar(proveedor.contacto) : '<span class="text-muted">Sin contacto</span>';
        const rtn = proveedor.rtn ? `<span class="emp-correo">RTN ${escapar(proveedor.rtn)}</span>` : '<span class="emp-correo text-muted">Sin RTN</span>';
        const telefono = proveedor.telefono ? escapar(proveedor.telefono) : '<span class="text-muted">Sin teléfono</span>';
        const correo = proveedor.correo ? `<span class="emp-correo">${escapar(proveedor.correo)}</span>` : '<span class="emp-correo text-muted">Sin correo</span>';
        const direccion = proveedor.direccion ? escapar(proveedor.direccion) : '<span class="text-muted">Sin dirección</span>';

        return `
            <tr class="${proveedor.activo ? '' : 'emp-fila-inactiva'}">
                <td>
                    <div class="emp-persona">
                        <span class="emp-avatar">${escapar(iniciales(proveedor.nombre))}</span>
                        <div>
                            <strong>${escapar(proveedor.nombre)}</strong>
                            ${rtn}
                        </div>
                    </div>
                </td>
                <td>${contacto}</td>
                <td class="emp-nowrap">${telefono}${correo}</td>
                <td>${direccion}</td>
                <td class="emp-nowrap"><span class="emp-estado emp-estado--${proveedor.activo ? 'activo' : 'inactivo'}">${proveedor.activo ? 'Activo' : 'Inactivo'}</span></td>
                <td>
                    <div class="emp-acciones">
                        <button type="button" class="emp-accion emp-accion--editar" data-editar="${proveedor.id}">
                            <i class="bi bi-pencil"></i> Editar
                        </button>
                        <button type="button" class="emp-accion emp-accion--${proveedor.activo ? 'desactivar' : 'activar'}"
                            data-estado="${proveedor.id}" data-nombre="${escapar(proveedor.nombre)}"
                            data-activo="${proveedor.activo ? 1 : 0}">${botonEstado}</button>
                    </div>
                </td>
            </tr>`;
    }

    function numerosVisibles(pagina, ultima) {
        const numeros = [];
        for (let numero = 1; numero <= ultima; numero++) {
            const cerca = Math.abs(numero - pagina) <= 1;
            const extremo = numero === 1 || numero === ultima;
            if (cerca || extremo) numeros.push(numero);
            else if (numeros[numeros.length - 1] !== '...') numeros.push('...');
        }
        return numeros;
    }

    function pintarPaginacion(pagina, ultima, total) {
        resumenPaginas.textContent = total === 1 ? '1 proveedor' : `${total} proveedores`;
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

    function actualizarFiltros() {
        filtroEstado.classList.toggle('emp-filtro-activo', filtroEstado.value !== '');
        botonLimpiar.hidden = !filtroBuscar.value.trim() && filtroEstado.value === '';
    }

    function limpiarFiltros() {
        filtroBuscar.value = '';
        filtroEstado.value = '';
        cargar(1);
    }

    async function cargar(pagina = 1) {
        paginaActual = pagina;
        actualizarFiltros();

        const parametros = new URLSearchParams({ page: pagina });
        if (filtroBuscar.value.trim()) parametros.set('buscar', filtroBuscar.value.trim());
        if (filtroEstado.value) parametros.set('activo', filtroEstado.value);

        try {
            const datos = await zafiroFetch.get(`${urlListar}?${parametros}`);
            cuerpoTabla.innerHTML = datos.proveedores.length
                ? datos.proveedores.map(filaProveedor).join('')
                : '<tr><td colspan="6" class="text-center text-muted py-4">No hay proveedores con esos filtros.</td></tr>';
            pintarPaginacion(datos.pagina, datos.ultima_pagina, datos.total);
        } catch (error) {
            cuerpoTabla.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No se pudo cargar la lista.</td></tr>';
            mostrarAlerta('advertencia', 'No se pudo cargar la lista de proveedores. Intenta de nuevo.');
        }
    }

    function limpiarErrores() {
        formulario.querySelectorAll('.is-invalid').forEach((campo) => campo.classList.remove('is-invalid'));
        formulario.querySelectorAll('[data-error]').forEach((mensaje) => (mensaje.textContent = ''));
    }

    function pintarErrores(errores) {
        Object.entries(errores).forEach(([campo, mensajes]) => {
            const entrada = formulario.elements[campo];
            const mensaje = formulario.querySelector(`[data-error="${campo}"]`);
            if (entrada) entrada.classList.add('is-invalid');
            if (mensaje) mensaje.textContent = mensajes[0];
        });
        formulario.querySelector('.is-invalid')?.focus();
    }

    function abrirNuevo() {
        proveedorEditando = null;
        formulario.reset();
        limpiarErrores();
        tituloModal.textContent = 'Nuevo proveedor';
        modalProveedor.show();
    }

    async function abrirEditar(id) {
        try {
            const proveedor = await zafiroFetch.get(`${urlBase}/${id}`);
            proveedorEditando = proveedor.id;
            formulario.reset();
            limpiarErrores();
            formulario.elements.nombre.value = proveedor.nombre ?? '';
            formulario.elements.rtn.value = proveedor.rtn ?? '';
            formulario.elements.contacto.value = proveedor.contacto ?? '';
            formulario.elements.telefono.value = proveedor.telefono ?? '';
            formulario.elements.correo.value = proveedor.correo ?? '';
            formulario.elements.direccion.value = proveedor.direccion ?? '';
            tituloModal.textContent = `Editar a ${proveedor.nombre}`;
            modalProveedor.show();
        } catch (error) {
            mostrarAlerta('advertencia', 'No se pudo abrir el proveedor. Recarga la página.');
        }
    }

    async function guardar(evento) {
        evento.preventDefault();
        limpiarErrores();

        const datos = Object.fromEntries(new FormData(formulario));
        const url = proveedorEditando ? `${urlBase}/${proveedorEditando}` : urlBase;
        const metodo = proveedorEditando ? 'PUT' : 'POST';

        botonGuardar.disabled = true;
        botonGuardar.querySelector('.spinner-border').classList.remove('d-none');

        try {
            const respuesta = await zafiroFetch(url, { method: metodo, body: datos });
            modalProveedor.hide();
            mostrarAlerta('exito', respuesta.mensaje);
            cargar(proveedorEditando ? paginaActual : 1);
        } catch (error) {
            if (error.estado === 422 && error.datos?.errors) {
                pintarErrores(error.datos.errors);
            } else {
                modalProveedor.hide();
                mostrarAlerta('advertencia', error.datos?.mensaje ?? 'No se pudo guardar. Intenta de nuevo.');
            }
        } finally {
            botonGuardar.disabled = false;
            botonGuardar.querySelector('.spinner-border').classList.add('d-none');
        }
    }

    function abrirEstado(boton) {
        proveedorEstado = boton.dataset.estado;
        const activo = boton.dataset.activo === '1';
        textoEstado.textContent = activo
            ? `¿Desactivar a ${boton.dataset.nombre}? Ya no aparecerá para nuevas compras, pero su historial se conserva.`
            : `¿Activar a ${boton.dataset.nombre}? Podrá usarse nuevamente en compras.`;
        botonConfirmarEstado.textContent = activo ? 'Desactivar' : 'Activar';
        modalEstado.show();
    }

    async function confirmarEstado() {
        botonConfirmarEstado.disabled = true;
        try {
            const respuesta = await zafiroFetch.patch(`${urlBase}/${proveedorEstado}/estado`);
            mostrarAlerta('exito', respuesta.mensaje);
            cargar(paginaActual);
        } catch (error) {
            mostrarAlerta('advertencia', error.datos?.mensaje ?? 'No se pudo cambiar el estado.');
        } finally {
            botonConfirmarEstado.disabled = false;
            modalEstado.hide();
        }
    }

    filtroBuscar.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(() => cargar(1), 350);
    });
    filtroEstado.addEventListener('change', () => cargar(1));
    paginacion.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-pagina]');
        if (boton && !boton.disabled) cargar(Number(boton.dataset.pagina));
    });
    cuerpoTabla.addEventListener('click', (evento) => {
        const botonEditar = evento.target.closest('[data-editar]');
        const botonEstado = evento.target.closest('[data-estado]');
        if (botonEditar) abrirEditar(botonEditar.dataset.editar);
        if (botonEstado) abrirEstado(botonEstado);
    });
    document.getElementById('btn-nuevo').addEventListener('click', abrirNuevo);
    botonLimpiar.addEventListener('click', limpiarFiltros);
    formulario.addEventListener('submit', guardar);
    botonConfirmarEstado.addEventListener('click', confirmarEstado);

    cargar(1);
});
