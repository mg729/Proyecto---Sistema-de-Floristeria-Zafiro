function textoDias(dias) {
    if (dias === 0) return 'Hoy';
    if (dias === 1) return 'Mañana';
    return `${dias} días`;
}
async function cargarProximas() {
    const lista = document.getElementById('listaProximas');

    try {
        const respuesta = await enviarJson('/api/fechas-especiales/proximas');
        document.getElementById('cuentaProximas').textContent = respuesta.datos.length;

        lista.innerHTML = respuesta.datos.length
            ? respuesta.datos.map((f) => `
                <li class="list-group-item bg-transparent">
                    <div class="d-flex justify-content-between align-items-center">
                        <strong>${escaparHtml(f.titulo)}</strong>
                        ${chip(textoDias(f.dias_restantes), f.dias_restantes <= 3 ? 'zf-chip-amarillo' : 'zf-chip-verde')}
                    </div>
                    <div class="small">${escaparHtml(f.nombre_persona)} · ${fechaCorta(f.proxima_fecha)}</div>
                </li>`).join('')
            : '<li class="list-group-item bg-transparent">No tienes fechas en los próximos 15 días.</li>';
    } catch (error) {
        lista.innerHTML = `<li class="list-group-item bg-transparent">${escaparHtml(mensajeError(error))}</li>`;
    }
}

iniciarCrud({
    url: '/cuenta/fechas-especiales',
    modalId: 'modalFecha',
    formId: 'formFecha',
    tbodyId: 'tablaFechas',
    botonNuevoId: 'btnNuevaFecha',
    tituloNuevo: 'Nueva fecha especial',
    tituloEditar: 'Editar fecha especial',
    confirmarBorrar: '¿Eliminar esta fecha especial?',
    eliminarFila: true,   

    fila: (f) => `
        <td>
            <strong>${escaparHtml(f.titulo)}</strong>
            <div class="small">${escaparHtml(f.nombre_persona)}</div>
        </td>
        <td>
            ${fechaCorta(f.fecha)}
            ${f.es_anual ? `<div>${chip('Cada año')}</div>` : ''}
        </td>
        <td>${escaparHtml(f.ocasion?.nombre ?? '—')}</td>
        <td class="small">${Number(f.dias_anticipacion)} días antes</td>
        <td>${chipActivo(f.activo)}</td>
        <td class="text-end text-nowrap">${botonesFila('Eliminar')}</td>`,

    llenar: (form, f) => {
        llenarCampos(form, f, ['titulo', 'nombre_persona', 'ocasion_id', 'dias_anticipacion', 'notas']);
        form.elements.fecha.value = (f.fecha ?? '').slice(0, 10);
        marcarCasilla(form, 'es_anual', f.es_anual);
        marcarCasilla(form, 'activo', f.activo);
    },

    alCambiar: cargarProximas,   
});

cargarProximas();