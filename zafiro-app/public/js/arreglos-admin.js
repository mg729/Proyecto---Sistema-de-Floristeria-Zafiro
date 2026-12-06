(() => {
    const raiz = document.getElementById('arreglos');
    if (!raiz || typeof window.zafiroFetch !== 'function') return;

    const urlListar = raiz.dataset.urlListar;
    const urlBase = raiz.dataset.urlBase;
    const tamanos = window.ZAFIRO_TAMANOS || [];

    const alerta = document.getElementById('alerta-arreglos');
    const cuerpo = document.querySelector('#tabla-arreglos tbody');
    const resumen = document.getElementById('resumen-paginas');
    const paginacion = document.getElementById('paginacion');
    const buscar = document.getElementById('filtro-buscar');
    const filtroFormato = document.getElementById('filtro-formato');
    const filtroEstado = document.getElementById('filtro-estado');
    const btnLimpiar = document.getElementById('btn-limpiar');

    const modalEl = document.getElementById('modalArreglo');
    const modal = new bootstrap.Modal(modalEl);
    const form = document.getElementById('form-arreglo');
    const tituloModal = document.getElementById('modalArregloTitulo');
    const btnGuardar = document.getElementById('btn-guardar');
    const spinner = btnGuardar.querySelector('.spinner-border');
    const variantesCont = document.getElementById('variantes-contenedor');
    const imagenesActuales = document.getElementById('imagenes-actuales');

    const modalEstadoEl = document.getElementById('modalEstado');
    const modalEstado = new bootstrap.Modal(modalEstadoEl);
    const textoEstado = document.getElementById('texto-estado');
    const btnConfirmarEstado = document.getElementById('btn-confirmar-estado');

    let pagina = 1;
    let editandoId = null;
    let pendienteEstado = null;
    let timer = null;

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (m) => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
    const money = (n) => 'L ' + Number(n || 0).toLocaleString('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const mostrarAlerta = (tipo, mensaje) => {
        alerta.innerHTML = `<div class="alert alert-${tipo} alert-dismissible fade show" role="alert">${esc(mensaje)}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
    };
    const limpiarAlerta = () => { alerta.innerHTML = ''; };

    const limpiarErrores = () => {
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        form.querySelectorAll('[data-error]').forEach((el) => { el.textContent = ''; });
    };

    const mostrarErrores = (errores = {}, mensaje = 'Revisa los datos.') => {
        limpiarErrores();
        let primero = null;
        Object.entries(errores).forEach(([campo, msgs]) => {
            const key = campo.replace(/\.(\d+)\./g, '.$1.').replace(/\.(\d+)$/, '.$1'); // keep as-is
            const destino = form.querySelector(`[data-error="${CSS.escape(campo)}"]`) || form.querySelector(`[data-error="${CSS.escape(campo.split('.')[0])}"]`);
            if (destino) destino.textContent = msgs[0] || '';
            const input = form.querySelector(`[name="${CSS.escape(campo)}"]`);
            if (input) { input.classList.add('is-invalid'); primero = primero || input; }
        });
        // map nested variante errors to generic container
        Object.keys(errores).forEach((campo) => {
            if (campo.startsWith('variantes')) {
                const box = form.querySelector('[data-error="variantes"]');
                if (box && !box.textContent) box.textContent = errores[campo][0];
            }
            if (campo.startsWith('imagenes_nuevas')) {
                const input = document.getElementById('campo-imagenes');
                const box = form.querySelector('[data-error="imagenes_nuevas"]');
                if (input) input.classList.add('is-invalid');
                if (box) box.textContent = errores[campo][0];
            }
        });
        if (primero) primero.focus();
        mostrarAlerta('danger', mensaje);
    };

    const opcionesTamano = (seleccionado = '') => ['<option value="">Tamaño</option>'].concat(
        tamanos.map((t) => `<option value="${t.id}" ${String(t.id) === String(seleccionado) ? 'selected' : ''}>${esc(t.nombre)}</option>`)
    ).join('');

    const filaVariante = (v = {}) => {
        const id = v.id ?? '';
        const activo = v.activo !== false;
        return `
        <div class="arr-var-fila" data-variante-fila>
            <input type="hidden" data-var="id" value="${esc(id)}">
            <div>
                <select class="form-select" data-var="tamano_id">${opcionesTamano(v.tamano_id ?? '')}</select>
            </div>
            <div>
                <input type="text" class="form-control" data-var="sku" placeholder="SKU" value="${esc(v.sku ?? '')}" maxlength="30">
            </div>
            <div>
                <input type="number" class="form-control" data-var="precio" placeholder="Precio" min="0" step="0.01" value="${v.precio ?? ''}">
            </div>
            <div class="d-flex align-items-center gap-2">
                <div class="form-check form-switch mb-0" title="Activa">
                    <input class="form-check-input" type="checkbox" data-var="activo" ${activo ? 'checked' : ''}>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger" data-quitar-variante title="Quitar"><i class="bi bi-x-lg"></i></button>
            </div>
        </div>`;
    };

    const agregarVariante = (v = {}) => {
        variantesCont.insertAdjacentHTML('beforeend', filaVariante(v));
    };

    const obtenerVariantes = () => Array.from(variantesCont.querySelectorAll('[data-variante-fila]')).map((fila) => ({
        id: fila.querySelector('[data-var="id"]').value || null,
        tamano_id: fila.querySelector('[data-var="tamano_id"]').value,
        sku: fila.querySelector('[data-var="sku"]').value.trim(),
        precio: fila.querySelector('[data-var="precio"]').value,
        activo: fila.querySelector('[data-var="activo"]').checked,
    }));

    const renderVariantes = (variantes = []) => {
        if (!variantes.length) return '<span class="text-muted">Sin variantes</span>';
        return '<div class="arr-variantes">' + variantes.map((v) => `
            <div class="arr-variante">
                <span class="${v.activo ? '' : 'text-decoration-line-through text-muted'}">${esc(v.tamano || 'Tamaño')} · ${esc(v.sku)}</span>
                <strong class="ms-1">${money(v.precio)}</strong>
                ${v.activo ? '' : '<span class="badge text-bg-secondary ms-1">Inactiva</span>'}
            </div>`).join('') + '</div>';
    };

    const renderOcasiones = (ocasiones = []) => ocasiones.length
        ? ocasiones.map((o) => `<span class="arr-ocasion">${esc(o.nombre)}</span>`).join('')
        : '<span class="text-muted">-</span>';

    const cargar = async () => {
        cuerpo.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Cargando arreglos...</td></tr>';
        const params = new URLSearchParams({ page: pagina });
        const q = buscar.value.trim();
        if (q) params.set('buscar', q);
        if (filtroFormato.value) params.set('formato_id', filtroFormato.value);
        if (filtroEstado.value !== '') params.set('activo', filtroEstado.value);
        btnLimpiar.hidden = !(q || filtroFormato.value || filtroEstado.value !== '');

        try {
            const datos = await window.zafiroFetch.get(`${urlListar}?${params.toString()}`);
            const items = datos.arreglos || [];
            if (!items.length) {
                cuerpo.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No se encontraron arreglos.</td></tr>';
            } else {
                cuerpo.innerHTML = items.map((a) => `
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                ${a.imagen_principal ? `<img class="arr-img" src="${esc(a.imagen_principal)}" alt="">` : '<div class="arr-img"></div>'}
                                <div>
                                    <div class="fw-semibold">${esc(a.nombre)}</div>
                                    <div class="small text-muted">${esc((a.descripcion || '').slice(0, 70))}${(a.descripcion || '').length > 70 ? '…' : ''}</div>
                                </div>
                            </div>
                        </td>
                        <td>${esc(a.formato?.nombre || '-')}</td>
                        <td>${renderVariantes(a.variantes)}</td>
                        <td>${renderOcasiones(a.ocasiones)}</td>
                        <td>${a.activo ? '<span class="badge text-bg-success">Activo</span>' : '<span class="badge text-bg-secondary">Inactivo</span>'}</td>
                        <td class="text-nowrap">
                            <button type="button" class="emp-accion emp-accion-editar" data-editar="${a.id}" title="Editar"><i class="bi bi-pencil-square"></i></button>
                            <button type="button" class="emp-accion ${a.activo ? 'emp-accion-desactivar' : 'emp-accion-activar'}" data-estado="${a.id}" data-nombre="${esc(a.nombre)}" data-activo="${a.activo ? '1' : '0'}" title="${a.activo ? 'Desactivar' : 'Activar'}">
                                <i class="bi ${a.activo ? 'bi-pause-circle' : 'bi-play-circle'}"></i>
                            </button>
                        </td>
                    </tr>`).join('');
            }
            resumen.textContent = `Mostrando ${items.length} de ${datos.total || 0} arreglos`;
            renderPaginacion(datos.pagina || 1, datos.ultima_pagina || 1);
        } catch (error) {
            cuerpo.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">No se pudieron cargar los arreglos.</td></tr>';
            mostrarAlerta('danger', error.message || 'No se pudieron cargar los arreglos.');
        }
    };

    const renderPaginacion = (actual, ultima) => {
        const items = [];
        const disabled = (cond) => cond ? ' disabled' : '';
        items.push(`<li class="page-item${disabled(actual <= 1)}"><button class="page-link" data-pagina="${actual - 1}">Anterior</button></li>`);
        for (let i = 1; i <= ultima; i++) {
            if (i === 1 || i === ultima || Math.abs(i - actual) <= 1) {
                items.push(`<li class="page-item${i === actual ? ' active' : ''}"><button class="page-link" data-pagina="${i}">${i}</button></li>`);
            } else if (Math.abs(i - actual) === 2) {
                items.push('<li class="page-item disabled"><span class="page-link">…</span></li>');
            }
        }
        items.push(`<li class="page-item${disabled(actual >= ultima)}"><button class="page-link" data-pagina="${actual + 1}">Siguiente</button></li>`);
        paginacion.innerHTML = items.join('');
    };

    const abrirNuevo = () => {
        editandoId = null;
        form.reset();
        limpiarErrores();
        limpiarAlerta();
        tituloModal.textContent = 'Nuevo arreglo';
        variantesCont.innerHTML = '';
        agregarVariante();
        imagenesActuales.innerHTML = '';
        document.getElementById('campo-activo').checked = true;
        modal.show();
    };

    const abrirEditar = async (id) => {
        limpiarErrores();
        limpiarAlerta();
        try {
            const a = await window.zafiroFetch.get(`${urlBase}/${id}`);
            editandoId = a.id;
            tituloModal.textContent = 'Editar arreglo';
            form.reset();
            document.getElementById('campo-nombre').value = a.nombre || '';
            document.getElementById('campo-formato').value = a.formato_arreglo_id || '';
            document.getElementById('campo-descripcion').value = a.descripcion || '';
            document.getElementById('campo-descripcion-botanica').value = a.descripcion_botanica || '';
            document.getElementById('campo-cuidados').value = a.cuidados || '';
            document.getElementById('campo-destacado').checked = !!a.destacado;
            document.getElementById('campo-activo').checked = !!a.activo;
            form.querySelectorAll('input[name="ocasiones[]"]').forEach((cb) => {
                cb.checked = (a.ocasiones || []).some((o) => String(o.id) === String(cb.value));
            });
            variantesCont.innerHTML = '';
            (a.variantes && a.variantes.length ? a.variantes : [{}]).forEach((v) => agregarVariante(v));
            imagenesActuales.innerHTML = (a.imagenes || []).map((img) => `
                <div class="text-center">
                    <img src="${esc(img.url)}" alt="" class="arr-img" style="width:72px;height:72px;">
                    <div class="small text-muted">#${img.orden}</div>
                </div>`).join('') || '<span class="small text-muted">Sin imágenes.</span>';
            modal.show();
        } catch (error) {
            mostrarAlerta('danger', error.message || 'No se pudo cargar el arreglo.');
        }
    };

    const guardar = async (evento) => {
        evento.preventDefault();
        limpiarErrores();
        limpiarAlerta();
        btnGuardar.disabled = true;
        spinner.classList.remove('d-none');

        const fd = new FormData();
        fd.append('nombre', document.getElementById('campo-nombre').value.trim());
        fd.append('formato_arreglo_id', document.getElementById('campo-formato').value);
        fd.append('descripcion', document.getElementById('campo-descripcion').value.trim());
        fd.append('descripcion_botanica', document.getElementById('campo-descripcion-botanica').value.trim());
        fd.append('cuidados', document.getElementById('campo-cuidados').value.trim());
        fd.append('destacado', document.getElementById('campo-destacado').checked ? '1' : '0');
        fd.append('activo', document.getElementById('campo-activo').checked ? '1' : '0');
        form.querySelectorAll('input[name="ocasiones[]"]:checked').forEach((cb) => fd.append('ocasiones[]', cb.value));

        const variantes = obtenerVariantes();
        variantes.forEach((v, i) => {
            if (v.id) fd.append(`variantes[${i}][id]`, v.id);
            fd.append(`variantes[${i}][tamano_id]`, v.tamano_id);
            fd.append(`variantes[${i}][sku]`, v.sku);
            fd.append(`variantes[${i}][precio]`, v.precio);
            fd.append(`variantes[${i}][activo]`, v.activo ? '1' : '0');
        });

        const archivos = document.getElementById('campo-imagenes').files;
        Array.from(archivos || []).forEach((archivo) => fd.append('imagenes_nuevas[]', archivo));

        let url = urlBase;
        if (editandoId) {
            url = `${urlBase}/${editandoId}`;
            fd.append('_method', 'PUT');
        }

        try {
            const datos = await window.zafiroFetch.post(url, fd);
            modal.hide();
            mostrarAlerta('success', datos.mensaje || 'Guardado correctamente.');
            await cargar();
        } catch (error) {
            if (error.datos?.errors) mostrarErrores(error.datos.errors, error.datos.message || 'Revisa los datos.');
            else mostrarAlerta('danger', error.message || 'No se pudo guardar.');
        } finally {
            btnGuardar.disabled = false;
            spinner.classList.add('d-none');
        }
    };

    const confirmarEstado = (id, nombre, activo) => {
        pendienteEstado = { id, activo: !activo };
        textoEstado.textContent = activo
            ? `¿Desactivar "${nombre}"? No se mostrará en el catálogo público.`
            : `¿Activar "${nombre}"?`;
        modalEstado.show();
    };

    const cambiarEstado = async () => {
        if (!pendienteEstado) return;
        btnConfirmarEstado.disabled = true;
        try {
            const datos = await window.zafiroFetch.patch(`${urlBase}/${pendienteEstado.id}/estado`, {});
            modalEstado.hide();
            mostrarAlerta('success', datos.mensaje || 'Estado actualizado.');
            await cargar();
        } catch (error) {
            mostrarAlerta('danger', error.message || 'No se pudo cambiar el estado.');
        } finally {
            btnConfirmarEstado.disabled = false;
            pendienteEstado = null;
        }
    };

    document.getElementById('btn-nuevo').addEventListener('click', abrirNuevo);
    document.getElementById('btn-agregar-variante').addEventListener('click', () => agregarVariante());
    variantesCont.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-quitar-variante]');
        if (!btn) return;
        const filas = variantesCont.querySelectorAll('[data-variante-fila]');
        if (filas.length <= 1) { mostrarAlerta('warning', 'Debe existir al menos una variante.'); return; }
        btn.closest('[data-variante-fila]').remove();
    });
    form.addEventListener('submit', guardar);
    btnConfirmarEstado.addEventListener('click', cambiarEstado);

    cuerpo.addEventListener('click', (e) => {
        const editar = e.target.closest('[data-editar]');
        if (editar) return void abrirEditar(editar.dataset.editar);
        const estado = e.target.closest('[data-estado]');
        if (estado) return void confirmarEstado(estado.dataset.estado, estado.dataset.nombre, estado.dataset.activo === '1');
    });

    paginacion.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-pagina]');
        if (!btn || btn.closest('.disabled')) return;
        const p = Number(btn.dataset.pagina);
        if (p >= 1) { pagina = p; cargar(); }
    });

    buscar.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => { pagina = 1; cargar(); }, 350); });
    filtroFormato.addEventListener('change', () => { pagina = 1; cargar(); });
    filtroEstado.addEventListener('change', () => { pagina = 1; cargar(); });
    btnLimpiar.addEventListener('click', () => { buscar.value = ''; filtroFormato.value = ''; filtroEstado.value = ''; pagina = 1; cargar(); });

    cargar();
})();
