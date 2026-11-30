document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('empleados');
    const urlListar = contenedor.dataset.urlListar;
    const urlBase = contenedor.dataset.urlBase;

    const cuerpoTabla = document.querySelector('#tabla-empleados tbody');
    const paginacion = document.getElementById('paginacion');
    const resumenPaginas = document.getElementById('resumen-paginas');
    const alerta = document.getElementById('alerta-empleados');

    const filtroBuscar = document.getElementById('filtro-buscar');
    const filtroRol = document.getElementById('filtro-rol');
    const filtroTienda = document.getElementById('filtro-tienda');
    const filtroEstado = document.getElementById('filtro-estado');
    const botonLimpiar = document.getElementById('btn-limpiar');

    const modalEmpleado = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEmpleado'));
    const tituloModal = document.getElementById('modalEmpleadoTitulo');
    const formulario = document.getElementById('form-empleado');
    const botonGuardar = document.getElementById('btn-guardar');
    const campoRol = document.getElementById('campo-rol');
    const etiquetaTienda = document.getElementById('etiqueta-tienda');
    const etiquetaPassword = document.getElementById('etiqueta-password');
    const ayudaPassword = document.getElementById('ayuda-password');

    const modalEstado = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEstado'));
    const textoEstado = document.getElementById('texto-estado');
    const botonConfirmarEstado = document.getElementById('btn-confirmar-estado');

    let paginaActual = 1;
    let empleadoEditando = null;
    let empleadoEstado = null;
    let espera;

    function escapar(texto) {
        const reemplazos = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(texto ?? '').replace(/[&<>"']/g, (caracter) => reemplazos[caracter]);
    }

    function iniciales(empleado) {
        return `${empleado.nombre.charAt(0)}${empleado.apellido.charAt(0)}`.toUpperCase();
    }

    function formatoIdentidad(numero) {
        return `${numero.slice(0, 4)}-${numero.slice(4, 8)}-${numero.slice(8)}`;
    }

    function formatoFecha(fecha) {
        const [anio, mes, dia] = fecha.split('-');
        return `${dia}/${mes}/${anio}`;
    }

    function mostrarAlerta(tipo, mensaje) {
        alerta.innerHTML = `<div class="zf-alerta zf-alerta--${tipo}" role="alert">${escapar(mensaje)}</div>`;
        clearTimeout(alerta.temporizador);
        alerta.temporizador = setTimeout(() => (alerta.innerHTML = ''), 4500);
    }

    function filaEmpleado(empleado) {
        const botonEstado = empleado.activo
            ? '<i class="bi bi-slash-circle"></i> Desactivar'
            : '<i class="bi bi-check-circle"></i> Activar';

        return `
            <tr class="${empleado.activo ? '' : 'emp-fila-inactiva'}">
                <td>
                    <div class="emp-persona">
                        <span class="emp-avatar">${escapar(iniciales(empleado))}</span>
                        <div>
                            <strong>${escapar(empleado.nombre)} ${escapar(empleado.apellido)}</strong>
                            <span class="emp-correo">${escapar(empleado.email)}</span>
                        </div>
                    </div>
                </td>
                <td class="emp-nowrap">${escapar(formatoIdentidad(empleado.numero_identidad))}</td>
                <td><span class="emp-rol">${escapar(empleado.rol.nombre)}</span></td>
                <td>${empleado.tienda ? escapar(empleado.tienda.nombre.replace('Zafiro ', '')) : '<span class="text-muted">General</span>'}</td>
                <td class="emp-nowrap">${escapar(formatoFecha(empleado.fecha_contratacion))}</td>
                <td class="emp-nowrap"><span class="emp-estado emp-estado--${empleado.activo ? 'activo' : 'inactivo'}">${empleado.activo ? 'Activo' : 'Inactivo'}</span></td>
                <td>
                    <div class="emp-acciones">
                        <button type="button" class="emp-accion emp-accion--editar" data-editar="${empleado.id}">
                            <i class="bi bi-pencil"></i> Editar
                        </button>
                        <button type="button" class="emp-accion emp-accion--${empleado.activo ? 'desactivar' : 'activar'}"
                            data-estado="${empleado.id}" data-nombre="${escapar(empleado.nombre)} ${escapar(empleado.apellido)}"
                            data-activo="${empleado.activo ? 1 : 0}">${botonEstado}</button>
                    </div>
                </td>
            </tr>`;
    }

    function numerosVisibles(pagina, ultima) {
        const numeros = [];

        for (let numero = 1; numero <= ultima; numero++) {
            const cerca = Math.abs(numero - pagina) <= 1;
            const extremo = numero === 1 || numero === ultima;

            if (cerca || extremo) {
                numeros.push(numero);
            } else if (numeros[numeros.length - 1] !== '...') {
                numeros.push('...');
            }
        }

        return numeros;
    }

    function pintarPaginacion(pagina, ultima, total) {
        resumenPaginas.textContent = total === 1 ? '1 empleado' : `${total} empleados`;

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
        const filtros = [filtroRol, filtroTienda, filtroEstado];
        filtros.forEach((filtro) => filtro.classList.toggle('emp-filtro-activo', filtro.value !== ''));
        botonLimpiar.hidden = !filtroBuscar.value.trim() && filtros.every((filtro) => filtro.value === '');
    }

    function limpiarFiltros() {
        filtroBuscar.value = '';
        filtroRol.value = '';
        filtroTienda.value = '';
        filtroEstado.value = '';
        cargar(1);
    }

    async function cargar(pagina = 1) {
        paginaActual = pagina;
        actualizarFiltros();

        const parametros = new URLSearchParams({ page: pagina });
        if (filtroBuscar.value.trim()) parametros.set('buscar', filtroBuscar.value.trim());
        if (filtroRol.value) parametros.set('rol_id', filtroRol.value);
        if (filtroTienda.value) parametros.set('tienda_id', filtroTienda.value);
        if (filtroEstado.value) parametros.set('activo', filtroEstado.value);

        try {
            const datos = await zafiroFetch.get(`${urlListar}?${parametros}`);

            cuerpoTabla.innerHTML = datos.empleados.length
                ? datos.empleados.map(filaEmpleado).join('')
                : '<tr><td colspan="7" class="text-center text-muted py-4">No hay empleados con esos filtros.</td></tr>';

            pintarPaginacion(datos.pagina, datos.ultima_pagina, datos.total);
        } catch (error) {
            cuerpoTabla.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No se pudo cargar la lista.</td></tr>';
            mostrarAlerta('advertencia', 'No se pudo cargar la lista de empleados. Intenta de nuevo.');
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

    function actualizarEtiquetaTienda() {
        const slug = campoRol.selectedOptions[0]?.dataset.slug;
        etiquetaTienda.textContent = slug === 'admin' ? 'Sucursal (opcional)' : 'Sucursal';
    }

    function abrirNuevo() {
        empleadoEditando = null;
        formulario.reset();
        limpiarErrores();
        tituloModal.textContent = 'Nuevo empleado';
        etiquetaPassword.textContent = 'Contraseña temporal';
        ayudaPassword.textContent = 'Mínimo 8 caracteres, con letras y números. El empleado la usará para su primer ingreso.';
        actualizarEtiquetaTienda();
        modalEmpleado.show();
    }

    async function abrirEditar(id) {
        try {
            const empleado = await zafiroFetch.get(`${urlBase}/${id}`);

            empleadoEditando = empleado.id;
            formulario.reset();
            limpiarErrores();

            formulario.elements.nombre.value = empleado.nombre;
            formulario.elements.apellido.value = empleado.apellido;
            formulario.elements.email.value = empleado.email;
            formulario.elements.telefono.value = empleado.telefono ?? '';
            formulario.elements.numero_identidad.value = empleado.numero_identidad;
            formulario.elements.fecha_contratacion.value = empleado.fecha_contratacion;
            formulario.elements.rol_id.value = empleado.rol.id;
            formulario.elements.tienda_id.value = empleado.tienda?.id ?? '';

            tituloModal.textContent = `Editar a ${empleado.nombre} ${empleado.apellido}`;
            etiquetaPassword.textContent = 'Nueva contraseña (opcional)';
            ayudaPassword.textContent = 'Déjala vacía para conservar la contraseña actual.';
            actualizarEtiquetaTienda();
            modalEmpleado.show();
        } catch (error) {
            mostrarAlerta('advertencia', 'No se pudo abrir el empleado. Recarga la página.');
        }
    }

    async function guardar(evento) {
        evento.preventDefault();
        limpiarErrores();

        const datos = Object.fromEntries(new FormData(formulario));
        const url = empleadoEditando ? `${urlBase}/${empleadoEditando}` : urlBase;
        const metodo = empleadoEditando ? 'PUT' : 'POST';

        botonGuardar.disabled = true;
        botonGuardar.querySelector('.spinner-border').classList.remove('d-none');

        try {
            const respuesta = await zafiroFetch(url, { method: metodo, body: datos });

            modalEmpleado.hide();
            mostrarAlerta('exito', respuesta.mensaje);
            cargar(empleadoEditando ? paginaActual : 1);
        } catch (error) {
            if (error.estado === 422 && error.datos?.errors) {
                pintarErrores(error.datos.errors);
            } else {
                modalEmpleado.hide();
                mostrarAlerta('advertencia', error.datos?.mensaje ?? 'No se pudo guardar. Intenta de nuevo.');
            }
        } finally {
            botonGuardar.disabled = false;
            botonGuardar.querySelector('.spinner-border').classList.add('d-none');
        }
    }

    function abrirEstado(boton) {
        empleadoEstado = boton.dataset.estado;
        const activo = boton.dataset.activo === '1';

        textoEstado.textContent = activo
            ? `¿Desactivar a ${boton.dataset.nombre}? Ya no podrá iniciar sesión, pero su historial se conserva.`
            : `¿Activar a ${boton.dataset.nombre}? Podrá volver a iniciar sesión.`;

        botonConfirmarEstado.textContent = activo ? 'Desactivar' : 'Activar';
        modalEstado.show();
    }

    async function confirmarEstado() {
        botonConfirmarEstado.disabled = true;

        try {
            const respuesta = await zafiroFetch.patch(`${urlBase}/${empleadoEstado}/estado`);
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

    [filtroRol, filtroTienda, filtroEstado].forEach((filtro) => filtro.addEventListener('change', () => cargar(1)));

    paginacion.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-pagina]');
        if (boton && !boton.disabled) {
            cargar(Number(boton.dataset.pagina));
        }
    });

    cuerpoTabla.addEventListener('click', (evento) => {
        const botonEditar = evento.target.closest('[data-editar]');
        const botonEstado = evento.target.closest('[data-estado]');

        if (botonEditar) abrirEditar(botonEditar.dataset.editar);
        if (botonEstado) abrirEstado(botonEstado);
    });

    document.getElementById('btn-nuevo').addEventListener('click', abrirNuevo);
    botonLimpiar.addEventListener('click', limpiarFiltros);
    campoRol.addEventListener('change', actualizarEtiquetaTienda);
    formulario.addEventListener('submit', guardar);
    botonConfirmarEstado.addEventListener('click', confirmarEstado);

    cargar(1);
});