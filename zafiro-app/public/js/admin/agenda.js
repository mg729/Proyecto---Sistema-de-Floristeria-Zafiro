(() => {
    const esc = (texto) => String(texto ?? '').replace(/[&<>"']/g, (c) => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
    ));
    const dinero = (n) => 'L ' + Number(n).toLocaleString('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const hora = (h) => String(h ?? '').slice(0, 5);
    const dia = (f) => String(f ?? '').slice(0, 10);

    const mostrarAlerta = (mensaje, tipo = 'success') => {
        const caja = document.getElementById('alertaAgenda');
        if (!caja) return;
        caja.innerHTML = `<div class="alert alert-${tipo} alert-dismissible fade show" role="alert">${esc(mensaje)}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div>`;
    };

    const limpiarErrores = (form) => {
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback').forEach((el) => { el.textContent = ''; });
    };

    const pintarErrores = (form, errores = {}) => {
        Object.entries(errores).forEach(([campo, mensajes]) => {
            const input = form.querySelector(`[name="${campo}"]`);
            if (!input) return;
            input.classList.add('is-invalid');
            const aviso = input.parentElement.querySelector('.invalid-feedback');
            if (aviso) aviso.textContent = mensajes[0];
        });
    };

    const botonesFila = (d, modal, urlBase, textoQuitar) => `
        <td class="text-end text-nowrap">
            <button type="button" class="btn btn-sm btn-warning" data-editar="${modal}" data-registro="${esc(JSON.stringify(d))}">Editar</button>
            <button type="button" class="btn btn-sm btn-danger" data-quitar="${urlBase}/${d.id}" data-texto="${textoQuitar}">${textoQuitar}</button>
        </td>`;

    const tablas = {
        tablaZonas: {
            form: 'formZona',
            modal: '#modalZona',
            vacio: 5,
            fila: (d, url) => `
                <td>${esc(d.nombre)}</td>
                <td>${esc(d.municipio?.nombre ?? '-')}</td>
                <td>${(d.tarifas ?? []).map((t) => `<span class="badge bg-secondary${t.activo ? '' : ' opacity-50'}">${esc(t.tienda?.codigo)}: ${dinero(t.costo)} · ${t.tiempo_estimado_min} min</span>`).join(' ')}</td>
                <td>${d.activo ? 'Activa' : 'Inactiva'}</td>
                ${botonesFila(d, '#modalZona', url, 'Desactivar')}`,
            llenar: (f, d) => {
                f.nombre.value = d.nombre;
                f.municipio_id.value = d.municipio_id;
                f.activo.checked = !!d.activo;
                const primera = (d.tarifas ?? [])[0];
                f.tienda_id.value = primera?.tienda_id ?? f.tienda_id.value;
                llenarTarifa(f);
            },
        },
        tablaTurnos: {
            form: 'formTurno',
            modal: '#modalTurno',
            vacio: 5,
            fila: (d, url) => `
                <td>${esc(d.nombre)}</td>
                <td>${hora(d.hora_inicio)} - ${hora(d.hora_fin)}</td>
                <td>${(d.cupos ?? []).map((c) => `<span class="badge bg-info text-dark${c.activo ? '' : ' opacity-50'}">${esc(c.tienda?.codigo)}: ${c.cupo_maximo}</span>`).join(' ')}</td>
                <td>${(d.cupos ?? []).some((c) => c.activo) ? 'Activo' : 'Inactivo'}</td>
                ${botonesFila(d, '#modalTurno', url, 'Desactivar')}`,
            llenar: (f, d) => {
                f.nombre.value = d.nombre;
                f.hora_inicio.value = hora(d.hora_inicio);
                f.hora_fin.value = hora(d.hora_fin);
                const primero = (d.cupos ?? [])[0];
                f.tienda_id.value = primero?.tienda_id ?? f.tienda_id.value;
                llenarCupo(f);
            },
        },
        tablaExcepciones: {
            form: 'formExcepcion',
            modal: '#modalExcepcion',
            vacio: 6,
            fila: (d, url) => `
                <td>${esc(dia(d.fecha))}</td>
                <td>${esc(d.tienda?.nombre ?? '-')}</td>
                <td>${esc(d.turno?.nombre ?? '-')}</td>
                <td>${d.cupo_maximo === 0 ? '<span class="badge bg-danger">Cerrado</span>' : esc(d.cupo_maximo)}</td>
                <td>${esc(d.motivo)}</td>
                ${botonesFila(d, '#modalExcepcion', url, 'Eliminar')}`,
            llenar: (f, d) => {
                f.tienda_id.value = d.tienda_id;
                f.turno_entrega_id.value = d.turno_entrega_id;
                f.fecha.value = dia(d.fecha);
                f.cupo_maximo.value = d.cupo_maximo;
                f.motivo.value = d.motivo;
            },
        },
    };

    const cache = {};

    const renderFiltrado = (tablaId) => {
        const tabla = document.getElementById(tablaId);
        if (!tabla) return;

        const cuerpo = tabla.querySelector('tbody');
        const texto = (document.getElementById('filtroBuscar')?.value ?? '').trim().toLowerCase();
        const estado = document.getElementById('filtroEstado')?.value ?? '';
        const filtrados = (cache[tablaId] ?? []).filter((d) => {
            const coincideTexto = !texto || JSON.stringify(d).toLowerCase().includes(texto);
            if (!coincideTexto) return false;
            if (estado === '') return true;
            const activo = tablaId === 'tablaTurnos' ? (d.cupos ?? []).some((c) => c.activo) : !!d.activo;
            return String(activo ? 1 : 0) === estado;
        });

        cuerpo.innerHTML = '';
        if (!filtrados.length) {
            cuerpo.innerHTML = `<tr><td colspan="${tablas[tablaId].vacio}" class="text-center text-muted">Sin resultados.</td></tr>`;
            return;
        }

        filtrados.forEach((d) => {
            const fila = document.createElement('tr');
            fila.dataset.id = d.id;
            fila.innerHTML = tablas[tablaId].fila(d, tabla.dataset.url);
            cuerpo.appendChild(fila);
        });
    };

    const actualizarCache = (tablaId, dato) => {
        const registros = cache[tablaId] ?? [];
        const indice = registros.findIndex((registro) => Number(registro.id) === Number(dato.id));
        if (indice === -1) {
            registros.unshift(dato);
        } else {
            registros[indice] = dato;
        }
        cache[tablaId] = registros;
        renderFiltrado(tablaId);
    };

    const quitarDeCache = (tablaId, id) => {
        cache[tablaId] = (cache[tablaId] ?? []).filter((dato) => Number(dato.id) !== Number(id));
        renderFiltrado(tablaId);
    };

    const llenarTarifa = (f) => {
        const t = (f._registro?.tarifas ?? []).find((x) => String(x.tienda_id) === f.tienda_id.value);
        f.costo.value = t ? t.costo : '';
        f.tiempo_estimado_min.value = t ? t.tiempo_estimado_min : '';
    };
    const llenarCupo = (f) => {
        const c = (f._registro?.cupos ?? []).find((x) => String(x.tienda_id) === f.tienda_id.value);
        f.cupo_maximo.value = c ? c.cupo_maximo : '';
        f.activo.checked = c ? !!c.activo : true;
    };

    const cargarTabla = async (tablaId) => {
        const tabla = document.getElementById(tablaId);
        const cuerpo = tabla.querySelector('tbody');

        try {
            const respuesta = await zafiroFetch.get(tabla.dataset.url);
            cache[tablaId] = respuesta.datos;
            renderFiltrado(tablaId);
        } catch (error) {
            cuerpo.innerHTML = `<tr><td colspan="${tablas[tablaId].vacio}" class="text-center text-danger">No se pudo cargar la lista.</td></tr>`;
        }
    };

    document.addEventListener('click', (evento) => {
        const nuevo = evento.target.closest('[data-nuevo]');
        const editar = evento.target.closest('[data-editar]');
        const boton = nuevo || editar;
        if (!boton) return;

        const modal = document.querySelector(boton.dataset.nuevo ?? boton.dataset.editar);
        const form = modal.querySelector('form');
        const config = Object.values(tablas).find((t) => t.form === form.id);

        form.reset();
        limpiarErrores(form);
        delete form.dataset.id;
        form._registro = null;

        if (editar) {
            const d = JSON.parse(editar.dataset.registro);
            form.dataset.id = d.id;
            form._registro = d;
            config.llenar(form, d);
        }

        bootstrap.Modal.getOrCreateInstance(modal).show();
    });

    document.addEventListener('change', (evento) => {
        const campo = evento.target;
        if (campo.name !== 'tienda_id' || !campo.form?._registro) return;

        if (campo.form.id === 'formZona') llenarTarifa(campo.form);
        if (campo.form.id === 'formTurno') llenarCupo(campo.form);
    });

    document.addEventListener('submit', async (evento) => {
        const form = evento.target.closest('form[data-tabla]');
        if (!form) return;

        evento.preventDefault();
        limpiarErrores(form);

        const datos = Object.fromEntries(new FormData(form));
        if (form.activo) datos.activo = form.activo.checked ? 1 : 0;

        const id = form.dataset.id;
        const url = id ? `${form.dataset.url}/${id}` : form.dataset.url;

        try {
            const respuesta = id
                ? await zafiroFetch(url, { method: 'PUT', body: datos })
                : await zafiroFetch.post(url, datos);

            actualizarCache(form.dataset.tabla, respuesta.datos);
            bootstrap.Modal.getInstance(form.closest('.modal')).hide();
            mostrarAlerta(respuesta.mensaje, 'success');
        } catch (error) {
            if (error.estado === 422) {
                pintarErrores(form, error.datos?.errors);
            } else {
                mostrarAlerta(error.datos?.message ?? 'No se pudo guardar.', 'danger');
            }
        }
    });

    document.addEventListener('click', async (evento) => {
        const boton = evento.target.closest('[data-quitar]');
        if (!boton) return;

        if (!confirm(`¿Seguro que quieres continuar? (${boton.dataset.texto})`)) return;

        const tablaId = boton.closest('table').id;

        try {
            const respuesta = await zafiroFetch.delete(boton.dataset.quitar);

            if (boton.dataset.texto === 'Eliminar') {
                quitarDeCache(tablaId, boton.closest('tr').dataset.id);
            } else {
                actualizarCache(tablaId, respuesta.datos);
            }
            mostrarAlerta(respuesta.mensaje, 'warning');
        } catch (error) {
            mostrarAlerta(error.datos?.message ?? 'No se pudo completar la acción.', 'danger');
        }
    });

    const cargarMetodos = async () => {
        const tabla = document.getElementById('tablaMetodos');
        if (!tabla) return;
        const cuerpo = tabla.querySelector('tbody');

        try {
            const respuesta = await zafiroFetch.get(tabla.dataset.url);
            cuerpo.innerHTML = respuesta.datos.map((m) => `
                <tr>
                    <td>${esc(m.nombre)}</td>
                    <td><code>${esc(m.slug)}</code></td>
                    <td>${m.requiere_comprobante ? 'Sí' : 'No'}</td>
                    <td>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" data-metodo="${tabla.dataset.url}/${m.id}" ${m.activo ? 'checked' : ''}
                                aria-label="Activar ${esc(m.nombre)}">
                        </div>
                    </td>
                </tr>`).join('');
        } catch (error) {
            cuerpo.innerHTML = '<tr><td colspan="4" class="text-center text-danger">No se pudo cargar la lista.</td></tr>';
        }
    };

    document.addEventListener('change', async (evento) => {
        const interruptor = evento.target.closest('[data-metodo]');
        if (!interruptor) return;

        try {
            const respuesta = await zafiroFetch(interruptor.dataset.metodo, {
                method: 'PUT',
                body: { activo: interruptor.checked ? 1 : 0 },
            });
            mostrarAlerta(respuesta.mensaje, 'success');
        } catch (error) {
            interruptor.checked = !interruptor.checked;
            mostrarAlerta(error.datos?.message ?? 'No se pudo actualizar.', 'danger');
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        ['input', 'change'].forEach((evento) => {
            document.getElementById('filtroBuscar')?.addEventListener(evento, () => Object.keys(cache).forEach(renderFiltrado));
            document.getElementById('filtroEstado')?.addEventListener(evento, () => Object.keys(cache).forEach(renderFiltrado));
        });
        Object.keys(tablas).forEach((id) => {
            if (document.getElementById(id)) cargarTabla(id);
        });
        cargarMetodos();
    });
})();
