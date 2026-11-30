// Pantalla 5.1: CRUD de insumos con filtros en vivo, paginación y modal, sin recargar la página
document.addEventListener('DOMContentLoaded', () => {
    const tabla = document.getElementById('tablaInsumos');
    const url = tabla.dataset.url;
    const storage = tabla.dataset.storage;
    const form = document.getElementById('formInsumo');
    const modal = new bootstrap.Modal(document.getElementById('modalInsumo'));
    const titulo = document.getElementById('tituloModalInsumo');
    const selectCategoria = document.getElementById('insumoCategoria');
    const camposBase = document.getElementById('camposBase');
    const camposFlor = document.getElementById('camposFlor');
    const fotoActual = document.getElementById('fotoActual');
    const inputColor = document.getElementById('insumoColor');
    const muestraColor = document.getElementById('muestraColor');
    const filtros = {
        buscar: document.getElementById('filtroBuscar'),
        categoria: document.getElementById('filtroCategoria'),
        activo: document.getElementById('filtroActivo'),
    };

    let insumos = [];
    let pagina = 1;
    let ultima = 1;

    // ----- Lista -----

    async function cargar() {
        const parametros = new URLSearchParams({
            buscar: filtros.buscar.value.trim(),
            categoria: filtros.categoria.value,
            activo: filtros.activo.value,
            page: pagina,
        });

        try {
            const respuesta = await Zafiro.enviarJson(`${url}?${parametros}`);
            insumos = respuesta.datos;
            pagina = respuesta.pagina;
            ultima = respuesta.ultima;
            pintar(respuesta.total);
        } catch (error) {
            Zafiro.mostrarAlerta(error.mensaje, 'danger');
        }
    }

    function pintar(total) {
        document.getElementById('resumenInsumos').textContent = `${total} insumo(s) · página ${pagina} de ${ultima}`;
        document.getElementById('btnAnterior').disabled = pagina <= 1;
        document.getElementById('btnSiguiente').disabled = pagina >= ultima;

        if (insumos.length === 0) {
            tabla.innerHTML = '<tr><td colspan="9" class="text-center py-4">No hay insumos con esos filtros.</td></tr>';
            return;
        }

        tabla.innerHTML = insumos.map(fila).join('');
    }

    function fila(i) {
        const color = Zafiro.colorSeguro(i.color_hex);
        const foto = i.imagen
            ? `<img src="${storage}/${encodeURI(i.imagen)}" class="zf-miniatura" alt="">`
            : '<div class="zf-foto" style="width:40px;height:40px">—</div>';

        return `
            <tr>
                <td>${foto}</td>
                <td><code>${Zafiro.escaparHtml(i.sku)}</code></td>
                <td>${color ? `<span class="zf-color" style="background:${color}"></span>` : ''}${Zafiro.escaparHtml(i.nombre)}</td>
                <td>${Zafiro.escaparHtml(i.categoria?.nombre)}</td>
                <td>${Zafiro.escaparHtml(i.unidad_medida?.abreviatura)}</td>
                <td class="text-end">${Zafiro.dinero(i.precio_componente)}</td>
                <td>${i.visible_en_creador ? '<span class="zf-chip">Sí</span>' : '<span class="zf-chip zf-chip-gris">No</span>'}</td>
                <td>${i.activo ? '<span class="zf-chip zf-chip-verde">Activo</span>' : '<span class="zf-chip zf-chip-gris">Inactivo</span>'}</td>
                <td class="text-end text-nowrap">
                    <button class="btn btn-sm btn-suave" data-editar="${i.id}" title="Editar" aria-label="Editar"><i class="bi bi-pencil"></i></button>
                    ${i.activo
                        ? `<button class="btn btn-sm btn-suave" data-desactivar="${i.id}" title="Desactivar" aria-label="Desactivar"><i class="bi bi-slash-circle"></i></button>`
                        : ''}
                </td>
            </tr>`;
    }

    // Los filtros recargan desde la pag 1; el buscador espera a que termine de escribir
    filtros.buscar.addEventListener('input', Zafiro.esperar(() => { pagina = 1; cargar(); }));
    filtros.categoria.addEventListener('change', () => { pagina = 1; cargar(); });
    filtros.activo.addEventListener('change', () => { pagina = 1; cargar(); });
    document.getElementById('btnAnterior').addEventListener('click', () => { pagina--; cargar(); });
    document.getElementById('btnSiguiente').addEventListener('click', () => { pagina++; cargar(); });

    // ----- Modal -----

    // Muestra los datos de la base o los botánicos según la categoría elegida
    function mostrarCamposSegunCategoria() {
        const slug = selectCategoria.selectedOptions[0]?.dataset.slug;
        camposBase.classList.toggle('d-none', slug !== 'bases');
        camposFlor.classList.toggle('d-none', !['flores', 'follajes'].includes(slug));
    }

    function pintarMuestraColor() {
        muestraColor.style.background = Zafiro.colorSeguro(inputColor.value) ?? 'transparent';
    }

    function abrir(insumo = null) {
        form.reset();
        Zafiro.limpiarErrores(form);
        form.dataset.id = insumo?.id ?? '';
        titulo.textContent = insumo ? 'Editar insumo' : 'Nuevo insumo';

        if (insumo) {
            const base = insumo.detalle_base ?? {};
            const flor = insumo.detalle_flor ?? {};
            const valores = {
                sku: insumo.sku,
                nombre: insumo.nombre,
                categoria_insumo_id: insumo.categoria_insumo_id,
                unidad_medida_id: insumo.unidad_medida_id,
                descripcion: insumo.descripcion,
                precio_componente: insumo.precio_componente,
                color_nombre: insumo.color_nombre,
                color_hex: insumo.color_hex,
                max_por_diseno: insumo.max_por_diseno,
                formato_arreglo_id: base.formato_arreglo_id,
                material: base.material,
                capacidad_min_tallos: base.capacidad_min_tallos,
                capacidad_max_tallos: base.capacidad_max_tallos,
                diametro_apertura_cm: base.diametro_apertura_cm,
                altura_cm: base.altura_cm,
                cargo_armado: base.cargo_armado,
                nombre_cientifico: flor.nombre_cientifico,
                origen: flor.origen,
                vida_florero_dias: flor.vida_florero_dias,
                temporada: flor.temporada,
                cuidados: flor.cuidados,
            };

            Object.entries(valores).forEach(([nombre, valor]) => {
                const campo = form.querySelector(`[name="${nombre}"]`);
                if (campo) {
                    campo.value = valor ?? '';
                }
            });

            document.getElementById('chkCreador').checked = Boolean(insumo.visible_en_creador);
            document.getElementById('chkActivo').checked = Boolean(insumo.activo);
        }

        // Foto actual (solo al editar)
        fotoActual.classList.toggle('d-none', !insumo?.imagen);
        if (insumo?.imagen) {
            fotoActual.src = `${storage}/${encodeURI(insumo.imagen)}`;
        }

        mostrarCamposSegunCategoria();
        pintarMuestraColor();
        modal.show();
    }

    selectCategoria.addEventListener('change', mostrarCamposSegunCategoria);
    inputColor.addEventListener('input', pintarMuestraColor);
    document.getElementById('btnNuevoInsumo').addEventListener('click', () => abrir());

    tabla.addEventListener('click', async (evento) => {
        const editar = evento.target.closest('[data-editar]');
        const desactivar = evento.target.closest('[data-desactivar]');

        if (editar) {
            abrir(insumos.find((i) => i.id === Number(editar.dataset.editar)));
        }

        if (desactivar && confirm('¿Desactivar este insumo? Ya no aparecerá en el Creador.')) {
            try {
                const respuesta = await Zafiro.enviarJson(`${url}/${desactivar.dataset.desactivar}`, 'DELETE');
                Zafiro.mostrarAlerta(respuesta.mensaje);
                cargar();
            } catch (error) {
                Zafiro.mostrarAlerta(error.mensaje, 'danger');
            }
        }
    });

    form.addEventListener('submit', async (evento) => {
        evento.preventDefault();   // evita que el formulario recargue la página
        Zafiro.limpiarErrores(form);

        const id = form.dataset.id;
        const datos = new FormData(form);
        if (id) {
            datos.append('_method', 'PUT');   // con archivos, PUT no llega: se manda POST + _method
        }

        const boton = form.querySelector('[type="submit"]');
        boton.disabled = true;

        try {
            const respuesta = await Zafiro.enviarJson(id ? `${url}/${id}` : url, 'POST', datos);
            modal.hide();
            Zafiro.mostrarAlerta(respuesta.mensaje);
            cargar();
        } catch (error) {
            if (error.estado === 422) {
                Zafiro.mostrarErrores(form, error.errors);
            } else {
                Zafiro.mostrarAlerta(error.mensaje, 'danger');
            }
        } finally {
            boton.disabled = false;
        }
    });

    cargar();
});
