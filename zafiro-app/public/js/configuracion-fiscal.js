document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('configuracion-fiscal');
    const urlEmpresa = contenedor.dataset.urlEmpresa;
    const urlLogo = contenedor.dataset.urlLogo;
    const urlPuntos = contenedor.dataset.urlPuntos;
    const urlCai = contenedor.dataset.urlCai;

    const alerta = document.getElementById('alerta-fiscal');
    const numero = new Intl.NumberFormat('es-HN');

    const formEmpresa = document.getElementById('form-empresa');
    const campoLogo = document.getElementById('campo-logo');
    const vistaLogo = document.getElementById('vista-logo');
    const sinLogo = document.getElementById('sin-logo');
    const accionesLogo = document.getElementById('acciones-logo');
    const logoPendiente = document.getElementById('logo-pendiente');
    const errorLogo = formEmpresa.querySelector('[data-error="logo"]');

    const cuerpoPuntos = document.querySelector('#tabla-puntos tbody');
    const modalPunto = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPunto'));
    const tituloPunto = document.getElementById('modalPuntoTitulo');
    const formPunto = document.getElementById('form-punto');
    const ayudaPunto = document.getElementById('ayuda-punto');

    const cuerpoCai = document.querySelector('#tabla-cai tbody');
    const modalCai = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCai'));
    const formCai = document.getElementById('form-cai');
    const selectPuntoCai = document.getElementById('campo-cai-punto');

    const estadosCai = {
        vigente: ['activo', 'Vigente'],
        pendiente: ['inactivo', 'Aún no inicia'],
        inactivo: ['inactivo', 'Inactivo'],
        agotado: ['inactivo', 'Agotado'],
        vencido: ['inactivo', 'Vencido'],
    };

    const filtros = {
        puntos: { texto: '', estado: '' },
        cai: { texto: '', estado: '' },
    };

    let logoGuardado = contenedor.dataset.logo;
    let puntos = [];
    let cais = [];
    let puntoEditando = null;

    function escapar(texto) {
        const reemplazos = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(texto ?? '').replace(/[&<>"']/g, (caracter) => reemplazos[caracter]);
    }

    function normalizar(texto) {
        return String(texto ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    }

    function mostrarAlerta(tipo, mensaje) {
        alerta.innerHTML = `<div class="zf-alerta zf-alerta--${tipo} mb-3" role="alert">${escapar(mensaje)}</div>`;
        alerta.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        clearTimeout(alerta.temporizador);
        alerta.temporizador = setTimeout(() => (alerta.innerHTML = ''), 4500);
    }

    function limpiarErrores(formulario) {
        formulario.querySelectorAll('.is-invalid').forEach((campo) => campo.classList.remove('is-invalid'));
        formulario.querySelectorAll('[data-error]').forEach((mensaje) => (mensaje.textContent = ''));
    }

    function mostrarErrores(formulario, errores) {
        Object.entries(errores).forEach(([campo, mensajes]) => {
            const entrada = formulario.querySelector(`[name="${campo}"]`);
            const mensaje = formulario.querySelector(`[data-error="${campo}"]`);
            if (entrada) entrada.classList.add('is-invalid');
            if (mensaje) mensaje.textContent = mensajes[0];
        });
        formulario.querySelector('.is-invalid:not([type="file"])')?.focus();
    }

    function cargando(boton, activo) {
        boton.disabled = activo;
        boton.querySelector('.spinner-border')?.classList.toggle('d-none', !activo);
    }

    async function enviar(formulario, boton, peticion) {
        limpiarErrores(formulario);
        cargando(boton, true);

        try {
            return await peticion();
        } catch (error) {
            if (error.estado === 422 && error.datos?.errors) {
                mostrarErrores(formulario, error.datos.errors);
            } else {
                mostrarAlerta('advertencia', error.datos?.mensaje ?? error.datos?.message ?? 'No se pudo guardar. Intenta de nuevo.');
            }
            return null;
        } finally {
            cargando(boton, false);
        }
    }

    function pintarLogo(url, pendiente = false) {
        vistaLogo.src = url || '';
        vistaLogo.classList.toggle('d-none', !url);
        sinLogo.classList.toggle('d-none', Boolean(url));
        accionesLogo.classList.toggle('d-none', !url);
        logoPendiente.classList.toggle('d-none', !pendiente);
    }

    function elegirLogo() {
        campoLogo.click();
    }

    sinLogo.addEventListener('click', elegirLogo);
    document.getElementById('btn-cambiar-logo').addEventListener('click', elegirLogo);

    campoLogo.addEventListener('change', () => {
        const archivo = campoLogo.files[0];
        if (!archivo) return;
        errorLogo.textContent = '';
        pintarLogo(URL.createObjectURL(archivo), true);
    });

    document.getElementById('btn-quitar-logo').addEventListener('click', async (evento) => {
        errorLogo.textContent = '';

        if (campoLogo.files.length) {
            campoLogo.value = '';
            pintarLogo(logoGuardado);
            return;
        }

        if (!confirm('¿Quitar el logo? Las facturas se verán solo con el nombre de la empresa.')) return;

        const boton = evento.currentTarget;
        boton.disabled = true;

        try {
            const respuesta = await zafiroFetch.delete(urlLogo);
            logoGuardado = '';
            pintarLogo('');
            mostrarAlerta('exito', respuesta.mensaje);
        } catch (error) {
            mostrarAlerta('advertencia', error.datos?.mensaje ?? 'No se pudo quitar el logo.');
        } finally {
            boton.disabled = false;
        }
    });

    formEmpresa.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        const datos = new FormData(formEmpresa);
        datos.append('_method', 'PUT');
        if (!campoLogo.files.length) datos.delete('logo');

        const respuesta = await enviar(formEmpresa, document.getElementById('btn-empresa'), () => zafiroFetch.post(urlEmpresa, datos));
        if (!respuesta) return;

        campoLogo.value = '';
        logoGuardado = respuesta.logo ?? '';
        pintarLogo(logoGuardado);
        mostrarAlerta('exito', respuesta.mensaje);
    });

    function filtrar(lista, filtro, campos) {
        const texto = normalizar(filtro.texto.trim());
        const coinciden = lista.filter((item) => !texto || campos.some((campo) => normalizar(item[campo]).includes(texto)));
        const conteo = {
            '': coinciden.length,
            activo: coinciden.filter((item) => item.activo).length,
            inactivo: coinciden.filter((item) => !item.activo).length,
        };
        const visibles = coinciden.filter((item) => filtro.estado === '' || item.activo === (filtro.estado === 'activo'));

        return { visibles, conteo };
    }

    function pintarConteo(nombre, conteo) {
        document.querySelectorAll(`[data-segmentos="${nombre}"] button`).forEach((boton) => {
            boton.querySelector('span').textContent = conteo[boton.dataset.estado];
        });
    }

    function sinResultados(columnas, total, nombre) {
        const mensaje = total ? 'Nada coincide con la búsqueda o el filtro.' : `Aún no hay ${nombre}.`;
        return `<tr><td colspan="${columnas}" class="text-center text-muted py-4">${mensaje}</td></tr>`;
    }

    function configurarFiltro(nombre, pintar) {
        let espera;

        document.getElementById(`buscar-${nombre}`).addEventListener('input', (evento) => {
            clearTimeout(espera);
            espera = setTimeout(() => {
                filtros[nombre].texto = evento.target.value;
                pintar();
            }, 200);
        });

        const segmentos = document.querySelector(`[data-segmentos="${nombre}"]`);
        segmentos.addEventListener('click', (evento) => {
            const boton = evento.target.closest('[data-estado]');
            if (!boton) return;
            segmentos.querySelectorAll('button').forEach((otro) => otro.setAttribute('aria-pressed', String(otro === boton)));
            filtros[nombre].estado = boton.dataset.estado;
            pintar();
        });
    }

    function filaPunto(punto) {
        return `
            <tr class="${punto.activo ? '' : 'emp-fila-inactiva'}">
                <td class="emp-nowrap"><strong class="font-monospace">${escapar(punto.prefijo)}</strong></td>
                <td>${escapar(punto.tienda)}</td>
                <td>${escapar(punto.descripcion)}</td>
                <td class="emp-nowrap"><span class="emp-estado emp-estado--${punto.activo ? 'activo' : 'inactivo'}">${punto.activo ? 'Activo' : 'Inactivo'}</span></td>
                <td>
                    <div class="emp-acciones">
                        <button type="button" class="emp-accion emp-accion--editar" data-editar-punto="${punto.id}">
                            <i class="bi bi-pencil"></i> Editar
                        </button>
                        <button type="button" class="emp-accion emp-accion--${punto.activo ? 'desactivar' : 'activar'}" data-estado-punto="${punto.id}">
                            <i class="bi bi-${punto.activo ? 'pause-circle' : 'play-circle'}"></i> ${punto.activo ? 'Desactivar' : 'Activar'}
                        </button>
                    </div>
                </td>
            </tr>`;
    }

    function pintarPuntos() {
        const { visibles, conteo } = filtrar(puntos, filtros.puntos, ['prefijo', 'tienda', 'descripcion']);
        pintarConteo('puntos', conteo);
        cuerpoPuntos.innerHTML = visibles.length ? visibles.map(filaPunto).join('') : sinResultados(5, puntos.length, 'puntos de emisión');
    }

    async function cargarPuntos() {
        try {
            puntos = await zafiroFetch.get(urlPuntos);
            pintarPuntos();

            selectPuntoCai.innerHTML = '<option value="">Elige el punto</option>' + puntos
                .filter((punto) => punto.activo)
                .map((punto) => `<option value="${punto.id}">${escapar(punto.prefijo)} · ${escapar(punto.tienda)} · ${escapar(punto.descripcion)}</option>`)
                .join('');
        } catch (error) {
            cuerpoPuntos.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">No se pudieron cargar los puntos.</td></tr>';
        }
    }

    function abrirPunto(punto = null) {
        puntoEditando = punto;
        formPunto.reset();
        limpiarErrores(formPunto);

        tituloPunto.textContent = punto ? `Editar punto ${punto.prefijo}` : 'Nuevo punto de emisión';
        formPunto.tienda_id.disabled = Boolean(punto);
        formPunto.codigo.disabled = Boolean(punto);
        ayudaPunto.hidden = !punto;

        if (punto) {
            formPunto.tienda_id.value = punto.tienda_id;
            formPunto.codigo.value = punto.codigo;
            formPunto.descripcion.value = punto.descripcion;
        }

        modalPunto.show();
    }

    formPunto.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        const boton = document.getElementById('btn-guardar-punto');

        const respuesta = await enviar(formPunto, boton, () => puntoEditando
            ? zafiroFetch(`${urlPuntos}/${puntoEditando.id}`, { method: 'PUT', body: { descripcion: formPunto.descripcion.value } })
            : zafiroFetch.post(urlPuntos, Object.fromEntries(new FormData(formPunto))));
        if (!respuesta) return;

        modalPunto.hide();
        mostrarAlerta('exito', respuesta.mensaje);
        await cargarPuntos();
        cargarCai();
    });

    cuerpoPuntos.addEventListener('click', async (evento) => {
        const editar = evento.target.closest('[data-editar-punto]');
        const estado = evento.target.closest('[data-estado-punto]');

        if (editar) {
            abrirPunto(puntos.find((punto) => punto.id === Number(editar.dataset.editarPunto)));
            return;
        }

        if (!estado) return;
        estado.disabled = true;

        try {
            const respuesta = await zafiroFetch.patch(`${urlPuntos}/${estado.dataset.estadoPunto}/estado`);
            mostrarAlerta('exito', respuesta.mensaje);
            cargarPuntos();
        } catch (error) {
            estado.disabled = false;
            mostrarAlerta('advertencia', error.datos?.mensaje ?? 'No se pudo cambiar el estado.');
        }
    });

    document.getElementById('btn-nuevo-punto').addEventListener('click', () => abrirPunto());

    function filaCai(cai) {
        const [clase, texto] = estadosCai[cai.estado];
        const puedeActivar = !cai.activo && !['vencido', 'agotado'].includes(cai.estado);

        return `
            <tr class="${cai.estado === 'vigente' ? '' : 'emp-fila-inactiva'}">
                <td>
                    <strong class="font-monospace">${escapar(cai.prefijo)}</strong>
                    <span class="emp-correo">${escapar(cai.tienda)} · ${escapar(cai.punto)}</span>
                </td>
                <td><span class="font-monospace small">${escapar(cai.cai)}</span></td>
                <td style="min-width: 190px">
                    <span class="emp-nowrap">${numero.format(cai.rango_inicial)} al ${numero.format(cai.rango_final)}</span>
                    <div class="progress my-1" style="height: 6px" role="progressbar" aria-label="Uso del rango" aria-valuenow="${cai.porcentaje}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar ${cai.porcentaje >= 90 ? 'bg-danger' : 'bg-success'}" style="width: ${cai.porcentaje}%"></div>
                    </div>
                    <span class="emp-correo">${numero.format(cai.usados)} usadas · ${numero.format(cai.disponibles)} libres</span>
                </td>
                <td class="emp-nowrap">
                    ${escapar(cai.fecha_autorizacion)}
                    <span class="emp-correo">hasta ${escapar(cai.fecha_limite_emision)}</span>
                </td>
                <td class="emp-nowrap"><span class="emp-estado emp-estado--${clase}">${texto}</span></td>
                <td>
                    <div class="emp-acciones">
                        ${cai.activo ? `<button type="button" class="emp-accion emp-accion--desactivar" data-estado-cai="${cai.id}">
                            <i class="bi bi-pause-circle"></i> Desactivar
                        </button>` : ''}
                        ${puedeActivar ? `<button type="button" class="emp-accion emp-accion--activar" data-estado-cai="${cai.id}">
                            <i class="bi bi-play-circle"></i> Activar
                        </button>` : ''}
                        ${cai.puede_eliminar ? `<button type="button" class="emp-accion emp-accion--desactivar" data-eliminar-cai="${cai.id}">
                            <i class="bi bi-trash"></i> Eliminar
                        </button>` : ''}
                    </div>
                </td>
            </tr>`;
    }

    function pintarCai() {
        const { visibles, conteo } = filtrar(cais, filtros.cai, ['cai', 'prefijo', 'tienda', 'punto']);
        pintarConteo('cai', conteo);
        cuerpoCai.innerHTML = visibles.length ? visibles.map(filaCai).join('') : sinResultados(6, cais.length, 'autorizaciones CAI');
    }

    async function cargarCai() {
        try {
            cais = await zafiroFetch.get(urlCai);
            pintarCai();
        } catch (error) {
            cuerpoCai.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No se pudieron cargar los CAI.</td></tr>';
        }
    }

    document.getElementById('btn-nuevo-cai').addEventListener('click', () => {
        formCai.reset();
        limpiarErrores(formCai);
        modalCai.show();
    });

    formCai.cai.addEventListener('input', () => {
        formCai.cai.value = formCai.cai.value.toUpperCase().replace(/[^0-9A-F-]/g, '');
    });

    formCai.addEventListener('submit', async (evento) => {
        evento.preventDefault();

        const respuesta = await enviar(formCai, document.getElementById('btn-guardar-cai'), () => zafiroFetch.post(urlCai, Object.fromEntries(new FormData(formCai))));
        if (!respuesta) return;

        modalCai.hide();
        mostrarAlerta('exito', respuesta.mensaje);
        cargarCai();
    });

    cuerpoCai.addEventListener('click', async (evento) => {
        const estado = evento.target.closest('[data-estado-cai]');
        const eliminar = evento.target.closest('[data-eliminar-cai]');
        const boton = estado ?? eliminar;

        if (!boton) return;
        if (eliminar && !confirm('¿Eliminar este CAI? Solo se puede porque aún no tiene facturas.')) return;

        boton.disabled = true;

        try {
            const respuesta = estado
                ? await zafiroFetch.patch(`${urlCai}/${estado.dataset.estadoCai}/estado`)
                : await zafiroFetch.delete(`${urlCai}/${eliminar.dataset.eliminarCai}`);
            mostrarAlerta('exito', respuesta.mensaje);
            cargarCai();
        } catch (error) {
            boton.disabled = false;
            mostrarAlerta('advertencia', error.datos?.mensaje ?? 'No se pudo completar la acción.');
        }
    });

    configurarFiltro('puntos', pintarPuntos);
    configurarFiltro('cai', pintarCai);
    cargarPuntos();
    cargarCai();
});