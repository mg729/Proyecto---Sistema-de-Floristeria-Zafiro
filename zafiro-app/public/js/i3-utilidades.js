// Funciones comunes de las pantallas del Integrante 3 (Fetch con CSRF y JSON).
// Si el I2 publica su utilidades.js con estas mismas funciones, se carga ese y se borra este archivo.

async function enviarJson(url, metodo = 'GET', datos = null) {
    const opciones = {
        method: metodo,
        headers: {
            'Accept': 'application/json',   
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
    };

    if (datos instanceof FormData) {
        opciones.body = datos;
    } else if (datos) {
        opciones.headers['Content-Type'] = 'application/json';
        opciones.body = JSON.stringify(datos);
    }

    const respuesta = await fetch(url, opciones);
    const json = await respuesta.json().catch(() => ({}));

    if (!respuesta.ok) {
        throw { estado: respuesta.status, ...json };
    }

    return json;
}

function escaparHtml(texto) {
    return String(texto ?? '').replace(/[&<>"']/g, (c) => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
    ));
}

function mensajeError(error) {
    return error.mensaje ?? error.message ?? 'Ocurrió un error. Intente de nuevo.';
}


function limpiarErrores(form) {
    form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    form.querySelectorAll('[data-error]').forEach((el) => {
        el.textContent = '';
        el.classList.remove('d-block');
    });
}

function mostrarErrores(form, errores) {
    for (const [campo, mensajes] of Object.entries(errores ?? {})) {
        const nombre = campo.split('.')[0];   // "arreglos.0" → "arreglos"

        form.querySelectorAll(`[name="${nombre}"], [name="${nombre}[]"]`).forEach((el) => {
            if (el.type !== 'hidden') el.classList.add('is-invalid');
        });

        const caja = form.querySelector(`[data-error="${nombre}"]`);
        if (caja) {
            caja.textContent = mensajes[0];
            caja.classList.add('d-block');
        }
    }

    form.querySelector('.is-invalid')?.focus();
}



function mostrarAlerta(texto, tipo = 'success') {
    let caja = document.getElementById('zfAlertas');
    if (!caja) {
        caja = document.createElement('div');
        caja.id = 'zfAlertas';
        caja.className = 'position-fixed top-0 end-0 p-3';
        caja.style.zIndex = 1090;
        document.body.append(caja);
    }

    const alerta = document.createElement('div');
    alerta.className = `alert alert-${tipo} shadow-sm mb-2`;
    alerta.setAttribute('role', 'alert');
    alerta.textContent = texto;
    caja.append(alerta);

    setTimeout(() => alerta.remove(), 3500);
}


function dinero(valor) {
    return Number(valor ?? 0).toLocaleString('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function fechaCorta(valor) {
    return valor ? valor.slice(0, 10).split('-').reverse().join('/') : '';
}

function aInputFecha(valor) {
    return valor ? valor.replace(' ', 'T').slice(0, 16) : '';
}

function ahoraTexto() {
    const d = new Date();
    const p = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
}

function textoDescuento(item) {
    return item.tipo_descuento === 'porcentaje' ? `${Number(item.valor)} %` : `L ${dinero(item.valor)}`;
}

const ESTADO_ZAFIRO = {
    'zf-chip-verde': 'zf-badge-estado--listo',
    'zf-chip-rojo': 'zf-badge-estado--cancelado',
    'zf-chip-amarillo': 'zf-badge-estado--pendiente',
    'zf-chip-gris': '',
};

function chip(texto, color = '') {
    const zafiro = ESTADO_ZAFIRO[color] ?? '';
    const neutro = zafiro ? '' : 'text-bg-light border';
    return `<span class="badge rounded-pill zf-badge-estado ${zafiro} ${neutro} zf-chip ${color}">${escaparHtml(texto)}</span>`;
}

function chipVigencia(item) {
    const ahora = ahoraTexto();
    if (!item.activo) return chip('Inactivo', 'zf-chip-gris');
    if (item.fecha_fin < ahora) return chip('Vencido', 'zf-chip-rojo');
    if (item.fecha_inicio > ahora) return chip('Programado', 'zf-chip-amarillo');
    return chip('Vigente', 'zf-chip-verde');
}

function chipActivo(activo) {
    return activo ? chip('Activo', 'zf-chip-verde') : chip('Inactivo', 'zf-chip-gris');
}

function botonesFila(textoBorrar = 'Desactivar') {
    const icono = textoBorrar === 'Eliminar' ? 'bi-trash3' : 'bi-slash-circle';
    const estiloBorrar = [
        '--bs-btn-color: var(--zf-burgundy, #800020)',
        '--bs-btn-bg: #fff',
        '--bs-btn-border-color: var(--zf-rosa-suave, #f8cdd4)',
        '--bs-btn-hover-color: #fff',
        '--bs-btn-hover-bg: var(--zf-rosa-antiguo, #c4455a)',
        '--bs-btn-hover-border-color: var(--zf-rosa-antiguo, #c4455a)',
        '--bs-btn-active-color: #fff',
        '--bs-btn-active-bg: var(--zf-burgundy, #800020)',
        '--bs-btn-active-border-color: var(--zf-burgundy, #800020)',
        'border-width: 2px',
    ].join('; ');

    return `<div class="d-inline-flex gap-2">
                <button type="button" class="btn btn-sm rounded-pill px-3 btn-suave zf-boton-secundario" data-accion="editar">
                    <i class="bi bi-pencil"></i> Editar
                </button>
                <button type="button" class="btn btn-sm rounded-pill px-3" style="${estiloBorrar}" data-accion="borrar">
                    <i class="bi ${icono}"></i> ${textoBorrar}
                </button>
            </div>`;
}


function llenarCampos(form, item, campos) {
    campos.forEach((campo) => {
        const el = form.elements[campo];
        if (el) el.value = item[campo] ?? '';
    });
}

function marcarCasilla(form, nombre, valor) {
    const casilla = form.querySelector(`input[type="checkbox"][name="${nombre}"]`);
    if (casilla) casilla.checked = !!valor;
}

function iniciarCrud(cfg) {
    const form = document.getElementById(cfg.formId);
    const modalEl = document.getElementById(cfg.modalId);
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const tbody = document.getElementById(cfg.tbodyId);
    const titulo = modalEl.querySelector('.modal-title');

    const pintarFila = (item) => {
        let tr = tbody.querySelector(`tr[data-id="${item.id}"]`);
        if (!tr) {
            tr = document.createElement('tr');
            tr.dataset.id = item.id;
            tbody.querySelector('[data-vacio]')?.remove();
            tbody.prepend(tr);
        }
        tr.dataset.json = JSON.stringify(item);
        tr.innerHTML = cfg.fila(item);
    };

    tbody.querySelectorAll('tr[data-id]').forEach((tr) => {
        tr.innerHTML = cfg.fila(JSON.parse(tr.dataset.json));
    });

 
    document.getElementById(cfg.botonNuevoId).addEventListener('click', () => {
        form.reset();
        form.dataset.id = '';
        limpiarErrores(form);
        titulo.textContent = cfg.tituloNuevo;
        cfg.alAbrir?.(form, null);
        modal.show();
    });

    tbody.addEventListener('click', async (evento) => {
        const tr = evento.target.closest('tr[data-id]');
        if (!tr) return;
        const item = JSON.parse(tr.dataset.json);

        if (evento.target.closest('[data-accion="editar"]')) {
            form.reset();
            limpiarErrores(form);
            form.dataset.id = item.id;
            titulo.textContent = cfg.tituloEditar;
            cfg.llenar(form, item);
            cfg.alAbrir?.(form, item);
            modal.show();
        }

        if (evento.target.closest('[data-accion="borrar"]')) {
            if (!confirm(cfg.confirmarBorrar ?? '¿Desactivar este registro?')) return;

            try {
                const respuesta = await enviarJson(`${cfg.url}/${item.id}`, 'DELETE');
                if (cfg.eliminarFila) {
                    tr.remove();
                } else {
                    pintarFila(respuesta.datos);
                }
                mostrarAlerta(respuesta.mensaje);
                cfg.alCambiar?.();
            } catch (error) {
                mostrarAlerta(mensajeError(error), 'danger');
            }
        }
    });
    
    form.addEventListener('submit', async (evento) => {
        evento.preventDefault();  
        limpiarErrores(form);

        const id = form.dataset.id;
        const datos = new FormData(form);
        cfg.antesDeEnviar?.(datos, form);
        if (id) datos.append('_method', 'PUT');

        const boton = form.querySelector('[type="submit"]');
        boton.disabled = true;

        try {
            const respuesta = await enviarJson(id ? `${cfg.url}/${id}` : cfg.url, 'POST', datos);
            pintarFila(respuesta.datos);
            modal.hide();
            mostrarAlerta(respuesta.mensaje);
            cfg.alCambiar?.();
        } catch (error) {
            if (error.estado === 422) {
                mostrarErrores(form, error.errors);
            } else {
                mostrarAlerta(mensajeError(error), 'danger');
            }
        } finally {
            boton.disabled = false;
        }
    });
}