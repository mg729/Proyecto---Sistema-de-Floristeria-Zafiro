//I5 - CRUD de categorias de insumo en modal, sin recargar la pag
document.addEventListener('DOMContentLoaded', () => {
    const tabla = document.getElementById('tablaCategorias');
    const url = tabla.dataset.url;
    const form = document.getElementById('formCategoria');
    const modal = new bootstrap.Modal(document.getElementById('modalCategoria'));
    const titulo = document.getElementById('tituloModalCategoria');
    const pasos = { 1: 'Base', 2: 'Flores', 3: 'Follaje', 4: 'Complementos' };
    let categorias = [];

    async function cargar() {
        try {
            const respuesta = await Zafiro.enviarJson(url);
            categorias = respuesta.datos;
            pintar();
        } catch (error) {
            Zafiro.mostrarAlerta(error.mensaje, 'danger');
        }
    }

    // Buscador sencillo: filtra por nombre o abreviatura/slug lo que ya se cargó
    function pintar() {
        const texto = document.getElementById('filtroBuscar').value.trim().toLowerCase();
        const visibles = categorias.filter((c) => !texto || Object.values(c).join(' ').toLowerCase().includes(texto));

        if (visibles.length === 0) {
            const mensaje = categorias.length ? 'Nada coincide con la búsqueda.' : 'No hay categorías registradas.';
            tabla.innerHTML = `<tr><td colspan="6" class="text-center py-4">${mensaje}</td></tr>`;
            return;
        }

        tabla.innerHTML = visibles.map((c) => `
            <tr>
                <td>${c.orden}</td>
                <td>${Zafiro.escaparHtml(c.nombre)}</td>
                <td>${c.paso_creador
                    ? `<span class="tl-chip">${c.paso_creador} · ${pasos[c.paso_creador] ?? ''}</span>`
                    : '<span class="tl-chip tl-chip-gris">No aparece</span>'}</td>
                <td class="small">${Zafiro.escaparHtml(c.descripcion)}</td>
                <td class="text-end">${c.insumos_count}</td>
                <td class="text-end text-nowrap">
                    <button class="btn btn-sm btn-suave" data-editar="${c.id}" title="Editar" aria-label="Editar"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-suave" data-eliminar="${c.id}" title="Eliminar" aria-label="Eliminar"><i class="bi bi-trash"></i></button>
                </td>
            </tr>`).join('');
    }

    function abrir(categoria = null) {
        form.reset();
        Zafiro.limpiarErrores(form);
        form.dataset.id = categoria?.id ?? '';
        titulo.textContent = categoria ? 'Editar categoría' : 'Nueva categoría';
        form.nombre.value = categoria?.nombre ?? '';
        form.paso_creador.value = categoria?.paso_creador ?? '';
        form.orden.value = categoria?.orden ?? '';
        form.descripcion.value = categoria?.descripcion ?? '';
        modal.show();
    }

    document.getElementById('btnNuevaCategoria').addEventListener('click', () => abrir());

    tabla.addEventListener('click', async (evento) => {
        const editar = evento.target.closest('[data-editar]');
        const eliminar = evento.target.closest('[data-eliminar]');

        if (editar) {
            abrir(categorias.find((c) => String(c.id) === editar.dataset.editar));
        }

        if (eliminar && confirm('¿Eliminar esta categoría?')) {
            try {
                const respuesta = await Zafiro.enviarJson(`${url}/${eliminar.dataset.eliminar}`, 'DELETE');
                Zafiro.mostrarAlerta(respuesta.mensaje);
                cargar();
            } catch (error) {
                Zafiro.mostrarAlerta(error.mensaje, 'danger');   // 409: tiene insumos
            }
        }
    });

    form.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        Zafiro.limpiarErrores(form);

        const id = form.dataset.id;
        // Sin archivos: se manda como JSON con el verbo real (POST para crear, PUT para editar)
        const datos = Object.fromEntries(new FormData(form));

        try {
            const respuesta = await Zafiro.enviarJson(id ? `${url}/${id}` : url, id ? 'PUT' : 'POST', datos);
            modal.hide();
            Zafiro.mostrarAlerta(respuesta.mensaje);
            cargar();
        } catch (error) {
            if (error.estado === 422) {
                Zafiro.mostrarErrores(form, error.errors);
            } else {
                Zafiro.mostrarAlerta(error.mensaje, 'danger');
            }
        }
    });

    document.getElementById('filtroBuscar').addEventListener('input', pintar);
    cargar();
});
