document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('perfil');
    const urlPerfil = contenedor.dataset.urlPerfil;
    const urlDirecciones = contenedor.dataset.urlDirecciones;

    const alerta = document.getElementById('prf-alerta');
    const nombreVisible = document.getElementById('prf-nombre');
    const inicialesVisibles = document.getElementById('prf-iniciales');
    const totalDirecciones = document.getElementById('prf-total-direcciones');
    const chipFactura = document.getElementById('prf-chip-factura');

    const formPerfil = document.getElementById('form-perfil');
    const botonGuardarPerfil = document.getElementById('btn-guardar-perfil');
    const quiereRtn = document.getElementById('perfil-quiere-rtn');
    const camposRtn = document.getElementById('perfil-campos-rtn');

    const listaDirecciones = document.getElementById('lista-direcciones');
    const modalDireccion = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDireccion'));
    const tituloModalDireccion = document.getElementById('modalDireccionTitulo');
    const formDireccion = document.getElementById('form-direccion');
    const botonGuardarDireccion = document.getElementById('btn-guardar-direccion');
    const campoAlias = document.getElementById('direccion-alias');
    const notaContacto = document.getElementById('nota-contacto');

    const modalEliminar = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEliminarDireccion'));
    const textoEliminar = document.getElementById('texto-eliminar');
    const botonConfirmarEliminar = document.getElementById('btn-confirmar-eliminar');

    let direcciones = [];
    let direccionEditando = null;
    let direccionEliminando = null;

    function escapar(texto) {
        const reemplazos = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(texto ?? '').replace(/[&<>"']/g, (caracter) => reemplazos[caracter]);
    }

    function mostrarAlerta(tipo, mensaje) {
        alerta.innerHTML = `<div class="zf-alerta zf-alerta--${tipo}" role="alert">${escapar(mensaje)}</div>`;
        clearTimeout(alerta.temporizador);
        alerta.temporizador = setTimeout(() => (alerta.innerHTML = ''), 4500);
    }

    function limpiarErrores(formulario) {
        formulario.querySelectorAll('.is-invalid').forEach((campo) => campo.classList.remove('is-invalid'));
        formulario.querySelectorAll('[data-error]').forEach((mensaje) => {
            mensaje.textContent = '';
            mensaje.style.display = '';
        });
    }

    function pintarErrores(formulario, errores) {
        Object.entries(errores).forEach(([campo, mensajes]) => {
            const entrada = formulario.elements[campo];
            const mensaje = formulario.querySelector(`[data-error="${campo}"]`);

            if (entrada) entrada.classList.add('is-invalid');
            if (mensaje) {
                mensaje.textContent = mensajes[0];
                mensaje.style.display = 'block';
            }
        });

        formulario.querySelector('.is-invalid')?.focus();
    }

    function cargando(boton, activo) {
        boton.disabled = activo;
        boton.querySelector('.spinner-border').classList.toggle('d-none', !activo);
    }

    quiereRtn.addEventListener('change', () => {
        camposRtn.hidden = !quiereRtn.checked;
    });

    formPerfil.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        limpiarErrores(formPerfil);

        const datos = Object.fromEntries(new FormData(formPerfil));

        if (!quiereRtn.checked) {
            datos.rtn = '';
            datos.nombre_facturacion = '';
        }

        cargando(botonGuardarPerfil, true);

        try {
            const respuesta = await zafiroFetch(urlPerfil, { method: 'PUT', body: datos });

            nombreVisible.textContent = `${datos.nombre} ${datos.apellido}`;
            inicialesVisibles.textContent = `${datos.nombre.charAt(0)}${datos.apellido.charAt(0)}`.toUpperCase();
            chipFactura.innerHTML = `<i class="bi bi-receipt"></i> ${datos.rtn ? 'Factura con RTN' : 'Consumidor final'}`;

            if (!quiereRtn.checked) {
                formPerfil.elements.rtn.value = '';
                formPerfil.elements.nombre_facturacion.value = '';
            }

            mostrarAlerta('exito', respuesta.mensaje);
        } catch (error) {
            if (error.estado === 422 && error.datos?.errors) {
                pintarErrores(formPerfil, error.datos.errors);
            } else {
                mostrarAlerta('advertencia', 'No se pudieron guardar tus datos. Intenta de nuevo.');
            }
        } finally {
            cargando(botonGuardarPerfil, false);
        }
    });

    function iconoDireccion(alias) {
        const texto = alias.toLowerCase();
        if (texto.includes('oficina') || texto.includes('trabajo')) return 'bi-briefcase';
        if (texto.includes('mam') || texto.includes('abuel') || texto.includes('pap')) return 'bi-heart';
        if (texto.includes('casa')) return 'bi-house';
        return 'bi-geo-alt';
    }

    function tarjetaDireccion(direccion) {
        return `
            <article class="prf-direccion ${direccion.es_principal ? 'prf-direccion--principal' : ''}">
                <div class="prf-direccion-encabezado">
                    <span class="prf-direccion-icono"><i class="bi ${iconoDireccion(direccion.alias)}"></i></span>
                    <h3 class="prf-direccion-alias h6">${escapar(direccion.alias)}</h3>
                    ${direccion.es_principal ? '<span class="prf-principal">Principal</span>' : ''}
                </div>
                <p class="prf-direccion-zona">${escapar(direccion.zona)}, ${escapar(direccion.municipio)}</p>
                <p class="prf-direccion-texto">${escapar(direccion.direccion_exacta)}</p>
                ${direccion.referencias ? `<p class="prf-direccion-detalle"><i class="bi bi-signpost"></i> ${escapar(direccion.referencias)}</p>` : ''}
                ${direccion.nombre_contacto ? `<p class="prf-direccion-detalle"><i class="bi bi-person"></i> Recibe ${escapar(direccion.nombre_contacto)}${direccion.telefono_contacto ? ` · ${escapar(direccion.telefono_contacto)}` : ''}</p>` : ''}
                <div class="prf-direccion-acciones">
                    <button type="button" class="prf-accion prf-accion--editar" data-editar="${direccion.id}"><i class="bi bi-pencil"></i> Editar</button>
                    ${direccion.es_principal ? '' : `<button type="button" class="prf-accion prf-accion--principal" data-principal="${direccion.id}"><i class="bi bi-star"></i> Hacer principal</button>`}
                    <button type="button" class="prf-accion prf-accion--eliminar" data-eliminar="${direccion.id}"><i class="bi bi-trash3"></i> Eliminar</button>
                </div>
            </article>`;
    }

    function pintarDirecciones(lista) {
        direcciones = lista;
        totalDirecciones.textContent = lista.length === 1 ? '1 dirección' : `${lista.length} direcciones`;

        listaDirecciones.innerHTML = lista.length
            ? lista.map(tarjetaDireccion).join('')
            : `<div class="prf-vacio"><i class="bi bi-flower1"></i>Todavía no tienes direcciones.<br>Agrega una para recibir tus arreglos.</div>`;
    }

    async function cargarDirecciones() {
        try {
            const datos = await zafiroFetch.get(urlDirecciones);
            pintarDirecciones(datos.direcciones);
        } catch (error) {
            listaDirecciones.innerHTML = '<p class="text-muted mb-0">No se pudieron cargar tus direcciones.</p>';
        }
    }

    function marcarSugerencia() {
        document.querySelectorAll('.prf-sugerencia').forEach((boton) => {
            boton.classList.toggle('activa', boton.dataset.alias === campoAlias.value.trim());
        });
    }

    function abrirDireccion(direccion = null) {
        direccionEditando = direccion?.id ?? null;
        formDireccion.reset();
        limpiarErrores(formDireccion);

        if (direccion) {
            formDireccion.elements.alias.value = direccion.alias;
            formDireccion.elements.zona_id.value = direccion.zona_id;
            formDireccion.elements.direccion_exacta.value = direccion.direccion_exacta;
            formDireccion.elements.referencias.value = direccion.referencias ?? '';
            formDireccion.elements.nombre_contacto.value = direccion.nombre_contacto ?? '';
            formDireccion.elements.telefono_contacto.value = direccion.telefono_contacto ?? '';
            formDireccion.elements.es_principal.checked = direccion.es_principal;
        } else {
            formDireccion.elements.nombre_contacto.value = `${formPerfil.elements.nombre.value} ${formPerfil.elements.apellido.value}`.trim();
            formDireccion.elements.telefono_contacto.value = formPerfil.elements.telefono.value;
        }

        notaContacto.hidden = Boolean(direccion);

        tituloModalDireccion.textContent = direccion ? `Editar «${direccion.alias}»` : 'Nueva dirección';
        marcarSugerencia();
        modalDireccion.show();
    }

    formDireccion.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        limpiarErrores(formDireccion);

        const datos = Object.fromEntries(new FormData(formDireccion));
        datos.es_principal = formDireccion.elements.es_principal.checked;

        const url = direccionEditando ? `${urlDirecciones}/${direccionEditando}` : urlDirecciones;
        const metodo = direccionEditando ? 'PUT' : 'POST';

        cargando(botonGuardarDireccion, true);

        try {
            const respuesta = await zafiroFetch(url, { method: metodo, body: datos });
            modalDireccion.hide();
            pintarDirecciones(respuesta.direcciones);
            mostrarAlerta('exito', respuesta.mensaje);
        } catch (error) {
            if (error.estado === 422 && error.datos?.errors) {
                pintarErrores(formDireccion, error.datos.errors);
            } else {
                modalDireccion.hide();
                mostrarAlerta('advertencia', 'No se pudo guardar la dirección. Intenta de nuevo.');
            }
        } finally {
            cargando(botonGuardarDireccion, false);
        }
    });

    async function hacerPrincipal(id) {
        try {
            const respuesta = await zafiroFetch.patch(`${urlDirecciones}/${id}/principal`);
            pintarDirecciones(respuesta.direcciones);
            mostrarAlerta('exito', respuesta.mensaje);
        } catch (error) {
            mostrarAlerta('advertencia', 'No se pudo cambiar la dirección principal.');
        }
    }

    function pedirEliminar(id) {
        const direccion = direcciones.find((item) => Number(item.id) === id);
        direccionEliminando = id;
        textoEliminar.textContent = `¿Eliminar «${direccion.alias}»? Esta dirección ya no aparecerá al hacer pedidos.`;
        modalEliminar.show();
    }

    botonConfirmarEliminar.addEventListener('click', async () => {
        botonConfirmarEliminar.disabled = true;

        try {
            const respuesta = await zafiroFetch.delete(`${urlDirecciones}/${direccionEliminando}`);
            pintarDirecciones(respuesta.direcciones);
            mostrarAlerta('exito', respuesta.mensaje);
        } catch (error) {
            mostrarAlerta('advertencia', 'No se pudo eliminar la dirección.');
        } finally {
            botonConfirmarEliminar.disabled = false;
            modalEliminar.hide();
        }
    });

    listaDirecciones.addEventListener('click', (evento) => {
        const editar = evento.target.closest('[data-editar]');
        const principal = evento.target.closest('[data-principal]');
        const eliminar = evento.target.closest('[data-eliminar]');

        if (editar) abrirDireccion(direcciones.find((item) => Number(item.id) === Number(editar.dataset.editar)));
        if (principal) hacerPrincipal(principal.dataset.principal);
        if (eliminar) pedirEliminar(Number(eliminar.dataset.eliminar));
    });

    document.querySelectorAll('.prf-sugerencia').forEach((boton) => {
        boton.addEventListener('click', () => {
            campoAlias.value = boton.dataset.alias;
            marcarSugerencia();
        });
    });

    campoAlias.addEventListener('input', marcarSugerencia);
    document.getElementById('btn-nueva-direccion').addEventListener('click', () => abrirDireccion());

    cargarDirecciones();
});