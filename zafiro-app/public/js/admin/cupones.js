const tiendasCupon = JSON.parse(document.getElementById('tablaCupones').dataset.tiendas || '{}');

iniciarCrud({
    url: '/admin/cupones',
    modalId: 'modalCupon',
    formId: 'formCupon',
    tbodyId: 'tablaCupones',
    botonNuevoId: 'btnNuevoCupon',
    tituloNuevo: 'Nuevo cupón',
    tituloEditar: 'Editar cupón',
    confirmarBorrar: '¿Desactivar este cupón?',

    fila: (c) => `
        <td>
            <strong>${escaparHtml(c.codigo)}</strong>
            <div class="small">${escaparHtml(c.descripcion ?? '')}</div>
            <div class="small">${escaparHtml(tiendasCupon[c.tienda_id] ?? 'Todas las tiendas')}</div>
        </td>
        <td>${textoDescuento(c)}</td>
        <td class="text-end">L ${dinero(c.monto_minimo)}</td>
        <td class="small">${fechaCorta(c.fecha_inicio)} – ${fechaCorta(c.fecha_fin)}</td>
        <td class="text-end">${c.usos_maximos ?? '∞'}</td>
        <td>${chipVigencia(c)}</td>
        <td class="text-end text-nowrap">${botonesFila()}</td>`,

    llenar: (form, c) => {
        llenarCampos(form, c, ['codigo', 'descripcion', 'tienda_id', 'tipo_descuento', 'valor',
                               'monto_minimo', 'usos_maximos', 'usos_por_cliente']);
        form.elements.fecha_inicio.value = aInputFecha(c.fecha_inicio);
        form.elements.fecha_fin.value = aInputFecha(c.fecha_fin);
        marcarCasilla(form, 'activo', c.activo);
    },
});