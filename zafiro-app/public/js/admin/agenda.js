async function fetchAgenda(url, metodo = 'GET', datos = null) {
    if (typeof enviarJson === 'function') {
        return enviarJson(url, metodo, datos);
    }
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
    const res = await fetch(url, opciones);
    const json = await res.json().catch(() => ({}));
    if (!res.ok) throw { estado: res.status, ...json };
    return json;
}

function esc(texto) {
    if (typeof escaparHtml === 'function') return escaparHtml(texto);
    const div = document.createElement('div');
    div.textContent = texto ?? '';
    return div.innerHTML;
}

function mostrarAlertaAgenda(msg, tipo = 'success') {
    const el = document.getElementById('alertaAgenda');
    if (el) el.innerHTML = `<div class="alert alert-${tipo} alert-dismissible fade show">${esc(msg)}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
}

function limpiarErroresForm(form) {
    form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    form.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
}

function pintarErroresForm(form, errors = {}) {
    Object.entries(errors).forEach(([campo, mensajes]) => {
        const input = form.querySelector(`[name="${campo}"]`);
        if (input) {
            input.classList.add('is-invalid');
            const fb = input.parentElement.querySelector('.invalid-feedback');
            if (fb) fb.textContent = mensajes[0];
        }
    });
}

function abrirModalZona() {
    const f = document.getElementById('formZona');
    f.reset();
    delete f.dataset.id;
    limpiarErroresForm(f);
}

function editarZona(z) {
    const f = document.getElementById('formZona');
    limpiarErroresForm(f);
    f.dataset.id = z.id;
    f.nombre.value = z.nombre;
    f.municipio_id.value = z.municipio_id;
    if (z.tarifas && z.tarifas.length) {
        f.tienda_id.value = z.tarifas[0].tienda_id;
        f.costo_envio.value = z.tarifas[0].costo_envio;
    }
    document.getElementById('zonaActivo').checked = !!z.activo;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalZona')).show();
}

function abrirModalTurno() {
    const f = document.getElementById('formTurno');
    f.reset();
    delete f.dataset.id;
    limpiarErroresForm(f);
}

function editarTurno(t) {
    const f = document.getElementById('formTurno');
    limpiarErroresForm(f);
    f.dataset.id = t.id;
    f.nombre.value = t.nombre;
    f.hora_inicio.value = (t.hora_inicio || '').slice(0, 5);
    f.hora_fin.value = (t.hora_fin || '').slice(0, 5);
    if (t.cupos && t.cupos.length) {
        f.tienda_id.value = t.cupos[0].tienda_id;
        f.cupo_maximo.value = t.cupos[0].cupo_maximo;
    }
    document.getElementById('turnoActivo').checked = !!t.activo;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTurno')).show();
}

function abrirModalExcepcion() {
    const f = document.getElementById('formExcepcion');
    f.reset();
    delete f.dataset.id;
    limpiarErroresForm(f);
}

function editarExcepcion(e) {
    const f = document.getElementById('formExcepcion');
    limpiarErroresForm(f);
    f.dataset.id = e.id;
    f.tienda_id.value = e.tienda_id;
    f.turno_entrega_id.value = e.turno_entrega_id;
    f.fecha.value = e.fecha;
    f.motivo.value = e.motivo;
    document.getElementById('excActivo').checked = !!e.activo;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalExcepcion')).show();
}

['formZona', 'formTurno', 'formExcepcion'].forEach(formId => {
    const form = document.getElementById(formId);
    if (!form) return;

    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        limpiarErroresForm(form);

        const id = form.dataset.id;
        const datos = new FormData(form);
        if (id) datos.append('_method', 'PUT');

        try {
            const url = id ? `${form.dataset.url}/${id}` : form.dataset.url;
            const res = await fetchAgenda(url, 'POST', datos);
            actualizarFilaAgenda(formId, res.datos);
            bootstrap.Modal.getInstance(form.closest('.modal')).hide();
            mostrarAlertaAgenda(res.mensaje, 'success');
        } catch (err) {
            if (err.estado === 422) {
                pintarErroresForm(form, err.errors);
            } else {
                mostrarAlertaAgenda(err.mensaje ?? 'Error al guardar.', 'danger');
            }
        }
    });
});

function actualizarFilaAgenda(formId, d) {
    let tablaId = '';
    let html = '';

    if (formId === 'formZona') {
        tablaId = 'tablaZonas';
        const tarifas = (d.tarifas || []).map(t => `<span class="badge bg-secondary">${esc(t.tienda?.codigo)}: L ${Number(t.costo_envio).toFixed(2)}</span>`).join(' ');
        html = `<td>${esc(d.nombre)}</td><td>${esc(d.municipio?.nombre ?? '-')}</td><td>${tarifas}</td><td>${d.activo ? 'Activa' : 'Inactiva'}</td>
                <td><button class="btn btn-sm btn-warning" onclick='editarZona(${JSON.stringify(d)})'>Editar</button>
                <button class="btn btn-sm btn-danger" onclick="desactivarRegistro('/admin/zonas/${d.id}', 'tablaZonas')">Desactivar</button></td>`;
    } else if (formId === 'formTurno') {
        tablaId = 'tablaTurnos';
        const cupos = (d.cupos || []).map(c => `<span class="badge bg-info text-dark">${esc(c.tienda?.codigo)}: ${c.cupo_maximo}</span>`).join(' ');
        html = `<td>${esc(d.nombre)}</td><td>${esc(d.hora_inicio)} - ${esc(d.hora_fin)}</td><td>${cupos}</td><td>${d.activo ? 'Activo' : 'Inactivo'}</td>
                <td><button class="btn btn-sm btn-warning" onclick='editarTurno(${JSON.stringify(d)})'>Editar</button>
                <button class="btn btn-sm btn-danger" onclick="desactivarRegistro('/admin/turnos/${d.id}', 'tablaTurnos')">Desactivar</button></td>`;
    } else if (formId === 'formExcepcion') {
        tablaId = 'tablaExcepciones';
        html = `<td>${esc(d.fecha)}</td><td>${esc(d.tienda?.nombre ?? '-')}</td><td>${esc(d.turno?.nombre ?? '-')}</td><td>${esc(d.motivo)}</td><td>${d.activo ? 'Activa' : 'Inactiva'}</td>
                <td><button class="btn btn-sm btn-warning" onclick='editarExcepcion(${JSON.stringify(d)})'>Editar</button>
                <button class="btn btn-sm btn-danger" onclick="desactivarRegistro('/admin/excepciones/${d.id}', 'tablaExcepciones')">Desactivar</button></td>`;
    }

    const tbody = document.querySelector(`#${tablaId} tbody`);
    let tr = tbody.querySelector(`tr[data-id="${d.id}"]`);
    if (!tr) {
        tr = document.createElement('tr');
        tr.dataset.id = d.id;
        tbody.prepend(tr);
    }
    tr.innerHTML = html;
}

async function desactivarRegistro(url, tablaId) {
    try {
        const res = await fetchAgenda(url, 'DELETE');
        const tr = document.querySelector(`#${tablaId} tr[data-id="${res.datos.id}"]`);
        if (tr) tr.children[tr.children.length - 2].textContent = 'Inactivo';
        mostrarAlertaAgenda(res.mensaje, 'warning');
    } catch (err) {
        mostrarAlertaAgenda(err.mensaje ?? 'Error al desactivar.', 'danger');
    }
}

async function cambiarEstadoMetodo(id, activo) {
    try {
        const res = await fetchAgenda(`/admin/metodos-pago/${id}`, 'PUT', { activo: activo ? 1 : 0 });
        mostrarAlertaAgenda(res.mensaje, 'success');
    } catch (err) {
        mostrarAlertaAgenda(err.mensaje ?? 'Error al actualizar.', 'danger');
    }
}
