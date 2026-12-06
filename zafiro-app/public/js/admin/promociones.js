const formPromocion = document.getElementById('formPromocion');

function mostrarDestino(destino) {
    formPromocion.querySelectorAll('[data-destino]').forEach((bloque) => {
        bloque.classList.toggle('d-none', bloque.dataset.destino !== destino);
    });
}

formPromocion.querySelectorAll('[name="destino"]').forEach((radio) => {
    radio.addEventListener('change', () => mostrarDestino(radio.value));
});

iniciarCrud({
    url: '/admin/promociones',
    modalId: 'modalPromocion',
    formId: 'formPromocion',
    tbodyId: 'tablaPromociones',
    botonNuevoId: 'btnNuevaPromocion',
    tituloNuevo: 'Nueva promoción',
    tituloEditar: 'Editar promoción',
    confirmarBorrar: '¿Desactivar esta promoción?',

    fila: (p) => `
        <td>
            <strong>${escaparHtml(p.nombre)}</strong>
            <div class="small">${escaparHtml(p.descripcion ?? '')}</div>
            <div class="small">${escaparHtml(p.tienda?.codigo ?? 'Todas las tiendas')}</div>
        </td>
        <td>${textoDescuento(p)}</td>
        <td>${p.ocasion
            ? chip(`Ocasión: ${p.ocasion.nombre}`)
            : chip(`${(p.arreglos ?? []).length} arreglo(s)`)}</td>
        <td class="small">${fechaCorta(p.fecha_inicio)} – ${fechaCorta(p.fecha_fin)}</td>
        <td>${chipVigencia(p)}</td>
        <td class="text-end text-nowrap">${botonesFila()}</td>`,

    llenar: (form, p) => {
        llenarCampos(form, p, ['nombre', 'descripcion', 'tienda_id', 'tipo_descuento', 'valor', 'ocasion_id']);
        form.elements.fecha_inicio.value = aInputFecha(p.fecha_inicio);
        form.elements.fecha_fin.value = aInputFecha(p.fecha_fin);
        marcarCasilla(form, 'activo', p.activo);

        const ids = (p.arreglos ?? []).map((a) => Number(a.id));
        form.querySelectorAll('[name="arreglos[]"]').forEach((casilla) => {
            casilla.checked = ids.includes(Number(casilla.value));
        });
    },

    alAbrir: (form, p) => {
        const destino = p && (p.arreglos ?? []).length > 0 ? 'arreglos' : 'ocasion';
        form.querySelector(`[name="destino"][value="${destino}"]`).checked = true;
        mostrarDestino(destino);
    },

    antesDeEnviar: (datos) => {
        const destino = datos.get('destino');
        datos.delete('destino');

        if (destino === 'ocasion') {
            datos.delete('arreglos[]');      
        } else {
            datos.set('ocasion_id', '');     
        }
    },
});