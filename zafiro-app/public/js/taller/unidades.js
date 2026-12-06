// I5 - CRUD de unidades de medida en modal
document.addEventListener('DOMContentLoaded', () => {
    const tabla = document.getElementById('tablaUnidades');
    const url = tabla.dataset.url;
    const form = document.getElementById('formUnidad');
    const modal = new bootstrap.Modal(document.getElementById('modalUnidad'));
    const titulo = document.getElementById('tituloModalUnidad');
    let unidades = [];

    async function cargar() {
        try {
            const respuesta = await Zafiro.enviarJson(url);
            unidades = respuesta.datos;
            pintar();
        } catch (error) {
            Zafiro.mostrarAlerta(error.mensaje, 'danger');
        }
    }

    // Buscador sencillo: filtra por nombre o abreviatura/slug lo que ya se cargó
    function pintar() {
        const texto = document.getElementById('filtroBuscar').value.trim().toLowerCase();
        const visibles = unidades.filter((u) => !texto || Object.values(u).join(' ').toLowerCase().includes(texto));

        if (visibles.length === 0) {
            const mensaje = unidades.length ? 'Nada coincide con la búsqueda.' : 'No hay unidades registradas.';
            tabla.innerHTML = `<tr><td colspan="4" class="text-center py-4">${mensaje}</td></tr>`;
            return;
        }

        tabla.innerHTML = visibles.map((u) => `
            <tr>
                <td>${Zafiro.escaparHtml(u.nombre)}</td>
                <td><span class="tl-chip">${Zafiro.escaparHtml(u.abreviatura)}</span></td>
                <td class="text-end">${u.insumos_count}</td>
                <td class="text-end text-nowrap">
                    <button class="btn btn-sm btn-suave" data-editar="${u.id}" title="Editar" aria-label="Editar"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-suave" data-eliminar="${u.id}" title="Eliminar" aria-label="Eliminar"><i class="bi bi-trash"></i></button>
                </td>
            </tr>`).join('');
    }

    function abrir(unidad = null) {
        form.reset();
        Zafiro.limpiarErrores(form);
        form.dataset.id = unidad?.id ?? '';
        titulo.textContent = unidad ? 'Editar unidad' : 'Nueva unidad';
        form.nombre.value = unidad?.nombre ?? '';
        form.abreviatura.value = unidad?.abreviatura ?? '';
        modal.show();
    }

    document.getElementById('btnNuevaUnidad').addEventListener('click', () => abrir());

    tabla.addEventListener('click', async (evento) => {
        const editar = evento.target.closest('[data-editar]');
        const eliminar = evento.target.closest('[data-eliminar]');

        if (editar) {
            abrir(unidades.find((u) => String(u.id) === editar.dataset.editar));
        }

        if (eliminar && confirm('¿Eliminar esta unidad?')) {
            try {
                const respuesta = await Zafiro.enviarJson(`${url}/${eliminar.dataset.eliminar}`, 'DELETE');
                Zafiro.mostrarAlerta(respuesta.mensaje);
                cargar();
            } catch (error) {
                Zafiro.mostrarAlerta(error.mensaje, 'danger');   // 409: está en uso
            }
        }
    });

    form.addEventListener('submit', async (evento) => {
        evento.preventDefault();   // evita que el formulario recargue la página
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
