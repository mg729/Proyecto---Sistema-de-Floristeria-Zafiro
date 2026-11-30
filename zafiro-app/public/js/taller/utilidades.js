// Utilidades comunes del Integrante 5: Fetch con CSRF, errores de validación, avisos y escape de HTML.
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
        const json = await respuesta.json().catch(() => ({}));

        if (!respuesta.ok) {
            const mensajes = {
                401: 'Su sesión terminó. Vuelva a iniciar sesión.',
                403: 'No tiene permiso para esta acción.',
                419: 'La página expiró. Recárguela e intente de nuevo.',
            };
            throw {
                estado: respuesta.status,
                mensaje: json.mensaje ?? mensajes[respuesta.status] ?? 'Ocurrió un error. Intente de nuevo.',
                errors: json.errors ?? {},
            };
        }

        return json;
    }

    // Convierte el texto en texto seguro antes de meterlo con innerHTML (evita XSS)
    function escaparHtml(texto) {
        const div = document.createElement('div');
        div.textContent = texto ?? '';
        return div.innerHTML;
    }

    // Quita las marcas rojas y los mensajes de error de un formulario
    function limpiarErrores(form) {
        form.querySelectorAll('.is-invalid').forEach((campo) => campo.classList.remove('is-invalid'));
        form.querySelectorAll('.zf-error').forEach((mensaje) => mensaje.remove());
    }

    // Pone cada mensaje de error (respuesta 422 de Laravel) debajo de su campo
    function mostrarErrores(form, errores) {
        let primero = null;

        Object.entries(errores ?? {}).forEach(([campo, mensajes]) => {
            const control = form.querySelector(`[name="${campo}"]:not([type="hidden"])`);
            if (!control) {
                return;
            }

            control.classList.add('is-invalid');
            const aviso = document.createElement('div');
            aviso.className = 'invalid-feedback d-block zf-error';
            aviso.textContent = mensajes[0];
            control.insertAdjacentElement('afterend', aviso);
            primero = primero ?? control;
        });

        primero?.focus();
    }

    // Aviso pequeño arriba a la derecha que se cierra solo
    function mostrarAlerta(mensaje, tipo = 'success') {
        const contenedor = document.getElementById('zfAlertas');
        const alerta = document.createElement('div');
        alerta.className = `alert alert-${tipo} shadow-sm mb-2`;
        alerta.setAttribute('role', 'alert');
        alerta.textContent = mensaje;
        contenedor.appendChild(alerta);
        setTimeout(() => alerta.remove(), 4000);
    }

    // 25 → "L 25.00"
    function dinero(valor) {
        return 'L ' + Number(valor).toLocaleString('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // 12.00 → "12"; 12.50 → "12.5"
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
