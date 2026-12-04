document.addEventListener('DOMContentLoaded', () => {
    const zona = document.getElementById('fp-zona');
    const url = zona.dataset.url;

    const foto = document.getElementById('prf-foto');
    const iniciales = document.getElementById('prf-iniciales');
    const cargando = document.getElementById('fp-cargando');
    const campo = document.getElementById('campo-foto');
    const botonCambiar = document.getElementById('btn-cambiar-foto');
    const botonQuitar = document.getElementById('btn-quitar-foto');
    const alerta = document.getElementById('prf-alerta');

    const tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
    const tamanoMaximo = 4 * 1024 * 1024;

    function escapar(texto) {
        const reemplazos = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(texto ?? '').replace(/[&<>"']/g, (caracter) => reemplazos[caracter]);
    }

    function mostrarAlerta(tipo, mensaje) {
        alerta.innerHTML = `<div class="zf-alerta zf-alerta--${tipo}" role="alert">${escapar(mensaje)}</div>`;
        clearTimeout(alerta.temporizador);
        alerta.temporizador = setTimeout(() => (alerta.innerHTML = ''), 4500);
    }

    function pintarFoto(ruta) {
        foto.src = ruta || '';
        foto.classList.toggle('d-none', !ruta);
        iniciales.classList.toggle('d-none', Boolean(ruta));
        botonQuitar.hidden = !ruta;
    }

    function ocupado(activo) {
        cargando.classList.toggle('d-none', !activo);
        botonCambiar.disabled = activo;
        botonQuitar.disabled = activo;
    }

    botonCambiar.addEventListener('click', () => campo.click());

    campo.addEventListener('change', async () => {
        const archivo = campo.files[0];
        campo.value = '';
        if (!archivo) return;

        if (!tiposPermitidos.includes(archivo.type)) {
            mostrarAlerta('advertencia', 'Solo se permiten imágenes JPG, PNG o WEBP.');
            return;
        }

        if (archivo.size > tamanoMaximo) {
            mostrarAlerta('advertencia', 'La imagen no puede pesar más de 4 MB.');
            return;
        }

        const datos = new FormData();
        datos.append('foto', archivo);
        datos.append('_method', 'PUT');

        ocupado(true);

        try {
            const respuesta = await zafiroFetch.post(url, datos);
            pintarFoto(respuesta.foto);
            mostrarAlerta('exito', respuesta.mensaje);
        } catch (error) {
            mostrarAlerta('advertencia', error.datos?.errors?.foto?.[0] ?? 'No se pudo subir la foto. Intenta de nuevo.');
        } finally {
            ocupado(false);
        }
    });

    botonQuitar.addEventListener('click', async () => {
        if (!confirm('¿Quitar tu foto de perfil? Volverán a verse tus iniciales.')) return;

        ocupado(true);

        try {
            const respuesta = await zafiroFetch.delete(url);
            pintarFoto('');
            mostrarAlerta('exito', respuesta.mensaje);
        } catch (error) {
            mostrarAlerta('advertencia', 'No se pudo quitar la foto. Intenta de nuevo.');
        } finally {
            ocupado(false);
        }
    });
});