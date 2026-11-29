document.addEventListener('DOMContentLoaded', () => {
    const tarjeta = document.querySelector('.tarjeta-acceso');

    function mostrarPestana(nombre) {
        tarjeta.dataset.activa = nombre;

        document.querySelectorAll('.pestana').forEach((boton) => {
            const activa = boton.dataset.pestana === nombre;
            boton.classList.toggle('activa', activa);
            boton.setAttribute('aria-selected', activa);
        });

        document.querySelectorAll('.formulario').forEach((formulario) => {
            formulario.classList.toggle('visible', formulario.dataset.formulario === nombre);
        });
    }

    document.querySelectorAll('[data-pestana]').forEach((boton) => {
        boton.addEventListener('click', () => mostrarPestana(boton.dataset.pestana));
    });

    document.querySelectorAll('.ver-clave').forEach((boton) => {
        boton.addEventListener('click', () => {
            const campo = document.getElementById(boton.dataset.objetivo);
            const oculta = campo.type === 'password';

            campo.type = oculta ? 'text' : 'password';
            boton.querySelector('i').className = oculta ? 'bi bi-eye-slash' : 'bi bi-eye';
            boton.setAttribute('aria-label', oculta ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
    });

    document.querySelectorAll('.campo-secreto').forEach((campo) => {
        campo.addEventListener('focus', () => document.body.classList.add('ramo-discreto'));
        campo.addEventListener('blur', () => document.body.classList.remove('ramo-discreto'));
    });

    const clave = document.getElementById('registro-password');
    const fuerza = document.getElementById('fuerza');
    const fuerzaTexto = document.getElementById('fuerza-texto');
    const nombresNivel = ['Usa 8 caracteres o más, con letras y números.', 'Débil', 'Regular', 'Buena', 'Excelente'];

    clave.addEventListener('input', () => {
        const valor = clave.value;
        let nivel = 0;

        if (valor.length >= 8) nivel++;
        if (/[A-Za-z]/.test(valor) && /[0-9]/.test(valor)) nivel++;
        if (/[a-z]/.test(valor) && /[A-Z]/.test(valor)) nivel++;
        if (/[^A-Za-z0-9]/.test(valor) || valor.length >= 12) nivel++;

        fuerza.dataset.nivel = valor ? nivel : 0;
        fuerzaTexto.textContent = valor ? `Seguridad: ${nombresNivel[nivel] ?? nombresNivel[1]}` : nombresNivel[0];
        revisarCoincidencia();
    });

    const confirmacion = document.getElementById('registro-confirmacion');
    const estadoCoincide = document.getElementById('estado-coincide');

    function revisarCoincidencia() {
        if (!confirmacion.value) {
            estadoCoincide.innerHTML = '';
            return;
        }

        const iguales = confirmacion.value === clave.value;
        estadoCoincide.className = `estado-coincide mb-4 ${iguales ? 'estado-bien' : 'estado-mal'}`;
        estadoCoincide.innerHTML = iguales
            ? '<i class="bi bi-check-circle-fill"></i>Las contraseñas coinciden.'
            : '<i class="bi bi-x-circle-fill"></i>Las contraseñas no coinciden.';
    }

    confirmacion.addEventListener('input', revisarCoincidencia);

    const correo = document.getElementById('registro-email');
    const estadoCorreo = document.getElementById('estado-correo');
    let espera;

    function pintarCorreo(clase, icono, texto) {
        estadoCorreo.className = `estado-correo mb-3 ${clase}`;
        estadoCorreo.innerHTML = texto ? `<i class="bi ${icono}"></i>${texto}` : '';
    }

    async function consultarCorreo(email) {
        try {
            const respuesta = await fetch(`${correo.dataset.url}?email=${encodeURIComponent(email)}`, {
                headers: { Accept: 'application/json' },
            });

            if (!respuesta.ok) throw new Error('Respuesta no válida');

            const datos = await respuesta.json();

            if (correo.value.trim() !== email) return;

            if (!datos.valido) {
                pintarCorreo('estado-mal', 'bi-exclamation-circle-fill', 'Escribe un correo válido.');
            } else if (datos.disponible) {
                pintarCorreo('estado-bien', 'bi-check-circle-fill', 'Correo disponible.');
            } else {
                pintarCorreo('estado-mal', 'bi-x-circle-fill', 'Ya existe una cuenta con este correo.');
            }
        } catch (error) {
            pintarCorreo('', '', '');
        }
    }

    correo.addEventListener('input', () => {
        clearTimeout(espera);
        const email = correo.value.trim();

        if (!email) {
            pintarCorreo('', '', '');
            return;
        }

        pintarCorreo('estado-revisando', 'bi-hourglass-split', 'Revisando...');

        espera = setTimeout(() => consultarCorreo(email), 450);
    });

    document.querySelectorAll('.formulario').forEach((formulario) => {
        formulario.addEventListener('submit', () => {
            const boton = formulario.querySelector('.btn-zafiro');
            boton.disabled = true;
            boton.querySelector('.spinner-border').classList.remove('d-none');
        });
    });

    const video = document.getElementById('jardin-video');

    if (video) {
        video.muted = true;
        video.play().catch(() => {});
    }
});