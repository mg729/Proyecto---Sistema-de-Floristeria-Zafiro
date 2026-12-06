/**
 * I5 - Utilidades comunes: Fetch con CSRF, errores de validacion, avisos y escape de HTML.
 */

// Se carga en el layout, antes de los scripts de cada pantalla.
const Zafiro = (() => {
    // Envía una petición y devuelve el JSON. Si el servidor responde con error, lanza { estado, ...json }.
    async function enviarJson(url, metodo = 'GET', datos = null) {
        const opciones = {
            method: metodo,
            headers: {
                'Accept': 'application/json',   // sin esto, Laravel responde con redirecciones y HTML
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
        };

        if (datos instanceof FormData) {
            opciones.body = datos;   // el navegador pone el Content-Type (necesario para archivos)
        } else if (datos) {
            opciones.headers['Content-Type'] = 'application/json';
            opciones.body = JSON.stringify(datos);
        }

        const respuesta = await fetch(url, opciones);
        const esJson = (respuesta.headers.get('content-type') ?? '').includes('application/json');
        const json = esJson ? await respuesta.json() : {};

        if (!respuesta.ok) {
            const mensajes = {
                401: 'Su sesión terminó. Vuelva a iniciar sesión.',
                403: 'No tiene permiso para esta acción.',
                419: 'La página expiró. Recárguela e intente de nuevo.',
            };
            throw {
                estado: respuesta.status,
                // Los errores de validación de Laravel traen el texto útil dentro de "errors"
                mensaje: json.mensaje ?? Object.values(json.errors ?? {})[0]?.[0] ?? mensajes[respuesta.status] ?? 'Ocurrió un error. Intente de nuevo.',
                errors: json.errors ?? {},
            };
        }

        // Si llega HTML en vez de JSON, la dirección es de web.php (una pantalla) y no de api.php
        if (!esJson) {
            console.error('No llegó JSON desde', url);
            throw { estado: respuesta.status, mensaje: `La dirección ${url} no devolvió datos JSON. Revise que la vista use una ruta api.…`, errors: {} };
        }

        return json;
    }

    // Convierte el texto en texto seguro antes de meterlo con innerHTML
    function escaparHtml(texto) {
        const div = document.createElement('div');
        div.textContent = texto ?? '';
        return div.innerHTML;
    }

    // Quita las marcas rojas y los mensajes de error de un formulario
    function limpiarErrores(form) {
        form.querySelectorAll('.is-invalid').forEach((campo) => campo.classList.remove('is-invalid'));
        form.querySelectorAll('.tl-error').forEach((mensaje) => mensaje.remove());
    }

    // Pone cada mensaje de error (respuesta 422 de Laravel) debajo de su campo
    function mostrarErrores(form, errores) {
        let primero = null;

        Object.entries(errores ?? {}).forEach(([campo, mensajes]) => {
            const control = form.querySelector(`[name="${campo}"]:not([type="hidden"])`);
            if (!control) {
                mostrarAlerta(mensajes[0], 'danger');
                return;
            }

            control.classList.add('is-invalid');
            const aviso = document.createElement('div');
            aviso.className = 'invalid-feedback d-block tl-error';
            aviso.textContent = mensajes[0];
            control.insertAdjacentElement('afterend', aviso);
            primero = primero ?? control;
        });

        primero?.focus();
    }

    // Aviso pequeño arriba a la derecha que se cierra solo
    function mostrarAlerta(mensaje, tipo = 'success') {
        // El contenedor de avisos se crea la primera vez que se necesita
        let contenedor = document.getElementById('tlAlertas');
        if (!contenedor) {
            contenedor = document.createElement('div');
            contenedor.id = 'tlAlertas';
            contenedor.className = 'position-fixed top-0 end-0 p-3';
            contenedor.style.zIndex = '1100';
            document.body.appendChild(contenedor);
        }
        const alerta = document.createElement('div');
        alerta.className = `alert alert-${tipo} shadow-sm mb-2`;
        alerta.setAttribute('role', 'alert');
        alerta.textContent = mensaje || 'Ocurrió un error. Abra F12 → Consola para ver el detalle.';
        contenedor.appendChild(alerta);
        setTimeout(() => alerta.remove(), 4000);
    }

    //formatea un numero a Lempiras
    function dinero(valor) {
        return 'L ' + Number(valor).toLocaleString('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function cantidad(valor) {
        return Number(valor).toLocaleString('es-HN', { maximumFractionDigits: 2 });
    }

    // Espera a que el usuario deje de escribir antes de ejecutar (para los buscadores)
    function esperar(funcion, milisegundos = 300) {
        let temporizador;
        return (...argumentos) => {
            clearTimeout(temporizador);
            temporizador = setTimeout(() => funcion(...argumentos), milisegundos);
        };
    }

    // Color válido "#RRGGBB" o null (para no meter cualquier texto en un style)
    function colorSeguro(valor) {
        return /^#[0-9A-Fa-f]{6}$/.test(valor ?? '') ? valor : null;
    }

    return { enviarJson, escaparHtml, limpiarErrores, mostrarErrores, mostrarAlerta, dinero, cantidad, esperar, colorSeguro };
})();