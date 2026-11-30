const formPlantilla = document.getElementById('formPlantilla');

function actualizarVistaPrevia() {
    const texto = document.getElementById('vistaPreviaTexto');
    texto.style.fontFamily = formPlantilla.elements.fuente.value || 'Georgia';
    texto.style.color = formPlantilla.elements.color_texto.value;
    document.getElementById('vistaPreviaNombre').textContent = formPlantilla.elements.nombre.value;
}

['fuente', 'color_texto', 'nombre'].forEach((campo) => {
    formPlantilla.elements[campo].addEventListener('input', actualizarVistaPrevia);
});

const colorSeguro = (hex) => (/^#[0-9A-Fa-f]{6}$/.test(hex ?? '') ? hex : '#333333');

iniciarCrud({
    url: '/admin/plantillas',
    modalId: 'modalPlantilla',
    formId: 'formPlantilla',
    tbodyId: 'tablaPlantillas',
    botonNuevoId: 'btnNuevaPlantilla',
    tituloNuevo: 'Nueva plantilla',
    tituloEditar: 'Editar plantilla',
    confirmarBorrar: '¿Desactivar esta plantilla?',

    fila: (p) => `
        <td><strong>${escaparHtml(p.nombre)}</strong></td>
        <td>${escaparHtml(p.ocasion?.nombre ?? 'Cualquier ocasión')}</td>
        <td>${escaparHtml(p.fuente)}</td>
        <td>
            <span class="d-inline-block rounded-circle align-middle me-1"
                  style="width: 18px; height: 18px; background: ${colorSeguro(p.color_texto)};"></span>
            ${escaparHtml(p.color_texto)}
        </td>
        <td>${chipActivo(p.activo)}</td>
        <td class="text-end text-nowrap">${botonesFila()}</td>`,

    llenar: (form, p) => {
        llenarCampos(form, p, ['nombre', 'ocasion_id', 'fuente']);
        form.elements.color_texto.value = colorSeguro(p.color_texto);
        marcarCasilla(form, 'activo', p.activo);
    },

    alAbrir: () => actualizarVistaPrevia(),
});