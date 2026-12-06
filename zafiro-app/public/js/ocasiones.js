document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('ocasiones');
    const urlListar = contenedor.dataset.urlListar;
    const urlBase = contenedor.dataset.urlBase;

    const cuerpoTabla = document.querySelector('#tabla-ocasiones tbody');
    const paginacion = document.getElementById('paginacion');
    const resumenPaginas = document.getElementById('resumen-paginas');
    const alerta = document.getElementById('alerta-ocasiones');
    const filtroBuscar = document.getElementById('filtro-buscar');
    const filtroEstado = document.getElementById('filtro-estado');
    const botonLimpiar = document.getElementById('btn-limpiar');

    const modalOcasion = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalOcasion'));
    const tituloModal = document.getElementById('modalOcasionTitulo');
    const formulario = document.getElementById('form-ocasion');
    const botonGuardar = document.getElementById('btn-guardar');
    const modalEstado = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEstado'));
    const textoEstado = document.getElementById('texto-estado');
    const botonConfirmarEstado = document.getElementById('btn-confirmar-estado');

    const meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    let paginaActual = 1;
    let ocasionEditando = null;
    let ocasionEstado = null;
    let espera;

    function escapar(texto) {
        const reemplazos = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(texto ?? '').replace(/[&<>"']/g, (caracter) => reemplazos[caracter]);
    }

    function mostrarAlerta(tipo, mensaje) {
        alerta.innerHTML = `<div class="zf-alerta zf-alerta--${tipo}" role="alert">${escapar(mensaje)}</div>`;
        clearTimeout(alerta.temporizador);
        alerta.temporizador = setTimeout(() => (alerta.innerHTML = ''), 4500);
    }

    function etiquetaTemporada(ocasion) {
        if (!ocasion.mes_inicio || !ocasion.mes_fin) return '<span class="text-muted">Todo el año</span>';
        if (ocasion.mes_inicio === ocasion.mes_fin) return escapar(meses[ocasion.mes_inicio] || '');
        return `${escapar(meses[ocasion.mes_inicio] || '')} a ${escapar(meses[ocasion.mes_fin] || '')}`;
    }

    function colorChip(color) {
        if (!color) return '<span class="text-muted">—</span>';
        return `<span class="d-inline-flex align-items-center gap-2"><span style="width:18px;height:18px;border-radius:999px;background:${escapar(color)};border:1px solid rgba(0,0,0,.12);display:inline-block"></span><span class="text-muted small">${escapar(color)}</span></span>`;
    }

    function filaOcasion(ocasion) {
        const botonEstado = ocasion.activo
            ? '<i class="bi bi-slash-circle"></i> Desactivar'
            : '<i class="bi bi-check-circle"></i> Activar';
        const descripcion = ocasion.descripcion ? `<span class="emp-correo">${escapar(ocasion.descripcion)}</span>` : '';

        return `
            <tr class="${ocasion.activo ? '' : 'emp-fila-inactiva'}">
                <td>
                    <div class="emp-persona">
                        <span class="emp-avatar" style="background:${escapar(ocasion.color_hex || '#800020')}1f;color:${escapar(ocasion.color_hex || '#800020')}"><i class="bi bi-calendar-heart"></i></span>
                        <div><strong>${escapar(ocasion.nombre)}</strong>${descripcion}</div>
                    </div>
                </td>
                <td class="emp-nowrap">${etiquetaTemporada(ocasion)}</td>
                <td class="emp-nowrap">${colorChip(ocasion.color_hex)}</td>
                <td>${escapar(ocasion.orden)}</td>
                <td class="emp-nowrap"><span class="emp-estado emp-estado--${ocasion.activo ? 'activo' : 'inactivo'}">${ocasion.activo ? 'Activa' : 'Inactiva'}</span></td>
                <td>
                    <div class="emp-acciones">
                        <button type="button" class="emp-accion emp-accion--editar" data-editar="${ocasion.id}"><i class="bi bi-pencil"></i> Editar</button>
                        <button type="button" class="emp-accion emp-accion--${ocasion.activo ? 'desactivar' : 'activar'}"
                            data-estado="${ocasion.id}" data-nombre="${escapar(ocasion.nombre)}" data-activo="${ocasion.activo ? 1 : 0}">${botonEstado}</button>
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
        resumenPaginas.textContent = total === 1 ? '1 ocasión' : `${total} ocasiones`;
        if (ultima <= 1) { paginacion.innerHTML = ''; return; }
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

    async function cargar(pagina = 1) {
        paginaActual = pagina;
        actualizarFiltros();
        const parametros = new URLSearchParams({ page: pagina });
        if (filtroBuscar.value.trim()) parametros.set('buscar', filtroBuscar.value.trim());
        if (filtroEstado.value) parametros.set('activo', filtroEstado.value);
        try {
            const datos = await zafiroFetch.get(`${urlListar}?${parametros}`);
            cuerpoTabla.innerHTML = datos.ocasiones.length
                ? datos.ocasiones.map(filaOcasion).join('')
                : '<tr><td colspan="6" class="text-center text-muted py-4">No hay ocasiones con esos filtros.</td></tr>';
            pintarPaginacion(datos.pagina, datos.ultima_pagina, datos.total);
        } catch (error) {
            cuerpoTabla.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No se pudo cargar la lista.</td></tr>';
            mostrarAlerta('advertencia', 'No se pudo cargar la lista de ocasiones. Intenta de nuevo.');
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
        ocasionEditando = null;
        formulario.reset();
        formulario.elements.color_hex.value = '#E11D48';
        formulario.elements.orden.value = '0';
        limpiarErrores();
        tituloModal.textContent = 'Nueva ocasión';
        modalOcasion.show();
    }

    async function abrirEditar(id) {
        try {
            const ocasion = await zafiroFetch.get(`${urlBase}/${id}`);
            ocasionEditando = ocasion.id;
            formulario.reset();
            limpiarErrores();
            formulario.elements.nombre.value = ocasion.nombre ?? '';
            formulario.elements.descripcion.value = ocasion.descripcion ?? '';
            formulario.elements.mes_inicio.value = ocasion.mes_inicio ?? '';
            formulario.elements.mes_fin.value = ocasion.mes_fin ?? '';
            formulario.elements.color_hex.value = ocasion.color_hex ?? '#E11D48';
            formulario.elements.orden.value = ocasion.orden ?? 0;
            tituloModal.textContent = `Editar ${ocasion.nombre}`;
            modalOcasion.show();
        } catch (error) {
            mostrarAlerta('advertencia', 'No se pudo abrir la ocasión. Recarga la página.');
        }
    }

    async function guardar(evento) {
        evento.preventDefault();
        limpiarErrores();
        const datos = Object.fromEntries(new FormData(formulario));
        const url = ocasionEditando ? `${urlBase}/${ocasionEditando}` : urlBase;
        const metodo = ocasionEditando ? 'PUT' : 'POST';
        botonGuardar.disabled = true;
        botonGuardar.querySelector('.spinner-border').classList.remove('d-none');
        try {
            const respuesta = await zafiroFetch(url, { method: metodo, body: datos });
            modalOcasion.hide();
            mostrarAlerta('exito', respuesta.mensaje);
            cargar(ocasionEditando ? paginaActual : 1);
        } catch (error) {
            if (error.estado === 422 && error.datos?.errors) pintarErrores(error.datos.errors);
            else { modalOcasion.hide(); mostrarAlerta('advertencia', error.datos?.mensaje ?? 'No se pudo guardar. Intenta de nuevo.'); }
        } finally {
            botonGuardar.disabled = false;
            botonGuardar.querySelector('.spinner-border').classList.add('d-none');
        }
    }

    function abrirEstado(boton) {
        ocasionEstado = boton.dataset.estado;
        const activa = boton.dataset.activo === '1';
        textoEstado.textContent = activa
            ? `¿Desactivar "${boton.dataset.nombre}"? Ya no aparecerá como opción activa, pero los arreglos vinculados se conservan.`
            : `¿Activar "${boton.dataset.nombre}"?`;
        botonConfirmarEstado.textContent = activa ? 'Desactivar' : 'Activar';
        modalEstado.show();
    }

    async function confirmarEstado() {
        botonConfirmarEstado.disabled = true;
        try {
            const respuesta = await zafiroFetch.patch(`${urlBase}/${ocasionEstado}/estado`);
            mostrarAlerta('exito', respuesta.mensaje);
            cargar(paginaActual);
        } catch (error) {
            mostrarAlerta('advertencia', error.datos?.mensaje ?? 'No se pudo cambiar el estado.');
        } finally {
            botonConfirmarEstado.disabled = false;
            modalEstado.hide();
        }
    }

    filtroBuscar.addEventListener('input', () => { clearTimeout(espera); espera = setTimeout(() => cargar(1), 350); });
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
    botonLimpiar.addEventListener('click', () => { filtroBuscar.value = ''; filtroEstado.value = ''; cargar(1); });
    formulario.addEventListener('submit', guardar);
    botonConfirmarEstado.addEventListener('click', confirmarEstado);

    cargar(1);
});
