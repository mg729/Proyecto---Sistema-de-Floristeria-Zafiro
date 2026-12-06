(() => {
    const metaToken = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = metaToken?.getAttribute('content') ?? '';

    const abrirRespuesta = async (respuesta) => {
        const tipoContenido = respuesta.headers.get('content-type') ?? '';

        if (!tipoContenido.includes('application/json')) {
            return { respuesta, datos: null };
        }

        return { respuesta, datos: await respuesta.json() };
    };

    const zafiroFetch = async (url, opciones = {}) => {
        const metodo = (opciones.method ?? 'GET').toUpperCase();
        const cuerpo = opciones.body;
        const cabeceras = {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
            ...(opciones.headers ?? {}),
        };

        if (cuerpo !== undefined && cuerpo !== null && !(cuerpo instanceof FormData) && !cabeceras['Content-Type']) {
            cabeceras['Content-Type'] = 'application/json';
        }

        const { respuesta, datos } = await abrirRespuesta(
            await fetch(url, {
                ...opciones,
                method: metodo,
                headers: cabeceras,
                credentials: 'same-origin',
                body: cuerpo instanceof FormData || typeof cuerpo === 'string' ? cuerpo : cuerpo ? JSON.stringify(cuerpo) : undefined,
            }),
        );

        if (!respuesta.ok) {
            const error = new Error(datos?.message ?? `Error ${respuesta.status} al consultar ${url}`);
            error.estado = respuesta.status;
            error.datos = datos;
            throw error;
        }

        return datos;
    };

    window.zafiroFetch = zafiroFetch;
    window.zafiroFetch.get = (url, opciones = {}) => zafiroFetch(url, { ...opciones, method: 'GET' });
    window.zafiroFetch.post = (url, cuerpo, opciones = {}) => zafiroFetch(url, { ...opciones, method: 'POST', body: cuerpo });
    window.zafiroFetch.patch = (url, cuerpo, opciones = {}) => zafiroFetch(url, { ...opciones, method: 'PATCH', body: cuerpo });
    window.zafiroFetch.delete = (url, opciones = {}) => zafiroFetch(url, { ...opciones, method: 'DELETE' });

    document.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-carrito]');
        if (!boton) {
            return;
        }

        evento.preventDefault();
        const producto = {
            arreglo: boton.dataset.arreglo ?? null,
            variante: boton.dataset.variante ?? null,
            cantidad: Number(boton.dataset.cantidad ?? 1),
            irAlCarrito: boton.dataset.irCarrito === '1',
        };

        if (boton.dataset.endpoint) {
            window.zafiroFetch
                .post(boton.dataset.endpoint, producto)
                .then((datos) => window.dispatchEvent(new CustomEvent('zafiro:carrito-actualizado', { detail: datos })))
                .catch((error) => window.dispatchEvent(new CustomEvent('zafiro:carrito-error', { detail: { message: error.message } })));
            return;
        }

        window.dispatchEvent(new CustomEvent('zafiro:agregar-carrito', { detail: producto }));
    });

    const jardin = document.querySelector('[data-jardin]');
    let actualizandoDesplazamiento = false;
    const pintarDesplazamiento = () => {
        actualizandoDesplazamiento = false;
        if (!jardin) {
            return;
        }
        jardin.style.setProperty('--zf-scroll', `${window.scrollY}px`);
    };

    if (jardin) {
        pintarDesplazamiento();
        window.addEventListener(
            'scroll',
            () => {
                if (actualizandoDesplazamiento) {
                    return;
                }
                actualizandoDesplazamiento = true;
                window.requestAnimationFrame(pintarDesplazamiento);
            },
            { passive: true },
        );

        jardin.classList.add('zf-jardin-frente');
        window.setTimeout(() => {
            jardin.classList.remove('zf-jardin-frente');
            jardin.classList.add('zf-jardin-oculto');
        }, 12000);
    }
})();
