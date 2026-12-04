(() => {
    const raiz = document.getElementById('checkoutPagina');
    if (!raiz) return;

    const form = document.getElementById('formCheckout');
    const urls = {
        carrito: raiz.dataset.carritoUrl,
        agenda: raiz.dataset.agendaUrl,
        checkout: raiz.dataset.checkoutUrl,
        paginaCarrito: raiz.dataset.carritoPagina,
    };
    const tiendaId = raiz.dataset.tiendaId;
    const datos = JSON.parse(document.getElementById('datosCheckout')?.textContent ?? '{}');

    const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
    ));
    const dinero = (n) => 'L ' + Number(n).toLocaleString('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const campo = (nombre) => form.elements[nombre];
    const tipo = () => form.querySelector('[name="tipo"]:checked').value;
    const metodo = () => form.querySelector('[name="metodo_pago_id"]:checked');


    const avisar = (mensaje, tipoAlerta = 'danger') => {
        document.getElementById('checkoutAviso').innerHTML = `
            <div class="alert alert-${tipoAlerta} alert-dismissible fade show" role="alert">${esc(mensaje)}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div>`;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const limpiarErrores = () => {
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback').forEach((el) => { el.textContent = ''; });
        form.querySelectorAll('[data-error]').forEach((el) => { el.textContent = ''; });
        document.getElementById('errorAgenda').textContent = '';
    };

    const pintarError = (nombre, mensaje) => {
        if (nombre === 'fecha_entrega' || nombre === 'turno_entrega_id') {
            document.getElementById('errorAgenda').textContent = mensaje;
            return;
        }
        const input = campo(nombre);
        if (input && input.classList) {
            input.classList.add('is-invalid');
            const aviso = input.parentElement.querySelector('.invalid-feedback');
            if (aviso) aviso.textContent = mensaje;
            return;
        }
        const suelto = form.querySelector(`[data-error="${nombre}"]`);
        if (suelto) suelto.textContent = mensaje;
    };

    let paso = 1;

    const mostrarPaso = (n) => {
        paso = n;
        form.querySelectorAll('[data-paso]').forEach((s) => s.classList.toggle('d-none', Number(s.dataset.paso) !== n));
        document.querySelectorAll('[data-indicador]').forEach((b) => {
            const activo = Number(b.dataset.indicador) <= n;
            b.className = `badge rounded-pill ${activo ? 'text-bg-success' : 'text-bg-light border'}`;
        });
        document.getElementById('botonAtras').classList.toggle('invisible', n === 1);
        document.getElementById('botonSiguiente').classList.toggle('d-none', n === 3);
        document.getElementById('botonConfirmar').classList.toggle('d-none', n !== 3);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const validarPaso1 = () => {
        limpiarErrores();
        const faltas = {};
        if (tipo() === 'domicilio') {
            if (!campo('zona_id').value) faltas.zona_id = 'Escoge la zona de entrega.';
            if (!campo('direccion_entrega').value.trim()) faltas.direccion_entrega = 'Escribe la dirección de entrega.';
        }
        if (!campo('nombre_destinatario').value.trim()) faltas.nombre_destinatario = 'Escribe el nombre.';
        if (!campo('telefono_destinatario').value.trim()) faltas.telefono_destinatario = 'Escribe un teléfono.';
        if (!campo('fecha_entrega').value || !campo('turno_entrega_id').value) faltas.fecha_entrega = 'Escoge la fecha y el turno.';

        Object.entries(faltas).forEach(([n, m]) => pintarError(n, m));
        return Object.keys(faltas).length === 0;
    };

    document.getElementById('botonSiguiente').addEventListener('click', () => {
        if (paso === 1 && !validarPaso1()) return;
        mostrarPaso(paso + 1);
    });
    document.getElementById('botonAtras').addEventListener('click', () => mostrarPaso(paso - 1));


    const aplicarTipo = () => {
        const domicilio = tipo() === 'domicilio';
        document.getElementById('bloqueDomicilio').classList.toggle('d-none', !domicilio);
        document.getElementById('bloqueRetiro').classList.toggle('d-none', domicilio);
        document.getElementById('bloqueSorpresa').classList.toggle('d-none', !domicilio);
        document.getElementById('etiquetaDestinatario').textContent = domicilio ? 'Nombre de quien recibe' : 'Nombre de quien retira';
        cargarResumen();
    };
    form.querySelectorAll('[name="tipo"]').forEach((r) => r.addEventListener('change', aplicarTipo));
    campo('zona_id').addEventListener('change', cargarResumenSeguro);

    document.getElementById('libreta')?.addEventListener('change', (e) => {
        const d = datos.direcciones?.[e.target.value];
        document.getElementById('bloqueGuardar').classList.toggle('d-none', !!d);
        if (!d) return;

        campo('zona_id').value = d.zona_id;
        campo('direccion_entrega').value = d.direccion_exacta ?? '';
        campo('referencias').value = d.referencias ?? '';
        if (d.nombre_contacto) campo('nombre_destinatario').value = d.nombre_contacto;
        if (d.telefono_contacto) campo('telefono_destinatario').value = d.telefono_contacto;
        cargarResumen();
    });

    campo('guardar_direccion').addEventListener('change', (e) => {
        document.getElementById('alias_direccion').classList.toggle('d-none', !e.target.checked);
    });


    function cargarResumenSeguro() { cargarResumen(); }

    async function cargarResumen() {
        const caja = document.getElementById('resumenCheckout').querySelector('.card-body');
        const consulta = new URLSearchParams({ tipo: tipo() });
        if (tipo() === 'domicilio' && campo('zona_id').value) consulta.set('zona_id', campo('zona_id').value);

        try {
            const { datos: r } = await zafiroFetch.get(`${urls.carrito}?${consulta}`);

            if (!r.items.length) {
                window.location.href = urls.paginaCarrito;
                return;
            }

            const envio = tipo() === 'retiro_tienda'
                ? 'Gratis (retiro)'
                : (campo('zona_id').value ? (r.envio_disponible ? dinero(r.costo_envio) : 'No disponible') : 'Escoge tu zona');

            caja.innerHTML = `
                <h2 class="h5">Tu pedido</h2>
                <ul class="list-unstyled small mb-3">
                    ${r.items.map((i) => `<li class="d-flex justify-content-between"><span>${i.cantidad} × ${esc(i.descripcion)}</span><span>${dinero(i.total_linea)}</span></li>`).join('')}
                </ul>
                <div class="d-flex justify-content-between"><span>Subtotal</span><span>${dinero(r.subtotal)}</span></div>
                ${r.cupon ? `<div class="d-flex justify-content-between text-success"><span>Cupón ${esc(r.cupon.codigo)}</span><span>−${dinero(r.descuento_cupon)}</span></div>` : ''}
                <div class="d-flex justify-content-between"><span>Envío</span><span>${envio}</span></div>
                <div class="d-flex justify-content-between"><span>ISV (15%)</span><span>${dinero(r.isv)}</span></div>
                <hr>
                <div class="d-flex justify-content-between fs-5"><strong>Total</strong><strong>${dinero(r.total)}</strong></div>
                ${r.cupon_mensaje ? `<div class="small text-danger mt-2">${esc(r.cupon_mensaje)}</div>` : ''}
                <a class="small d-block mt-3" href="${esc(urls.paginaCarrito)}">Editar carrito</a>`;
        } catch (error) {
            caja.innerHTML = '<p class="text-danger mb-0">No se pudo cargar el resumen.</p>';
        }
    }

    const hoy = new Date();
    let mesActual = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
    const cacheMeses = {};
    let diaElegido = null;

    const claveMes = (f) => `${f.getFullYear()}-${String(f.getMonth() + 1).padStart(2, '0')}`;

    const cargarMes = async (mes) => {
        const clave = claveMes(mes);
        if (!cacheMeses[clave]) {
            const consulta = new URLSearchParams({ mes: clave, tienda_id: tiendaId });
            cacheMeses[clave] = (await zafiroFetch.get(`${urls.agenda}?${consulta}`)).datos;
        }
        return cacheMeses[clave];
    };

    const pintarCalendario = async () => {
        const tituloMes = document.getElementById('tituloMes');
        const rejilla = document.getElementById('calendarioDias');
        tituloMes.textContent = mesActual.toLocaleDateString('es-HN', { month: 'long', year: 'numeric' });
        rejilla.innerHTML = '<div class="col-12 text-muted small">Cargando cupos…</div>';

        document.getElementById('mesAnterior').disabled = claveMes(mesActual) <= claveMes(hoy);

        let dias;
        try {
            dias = await cargarMes(mesActual);
        } catch (error) {
            rejilla.innerHTML = '<div class="col-12 text-danger small">No se pudo cargar la agenda.</div>';
            return;
        }

        const desfase = (mesActual.getDay() + 6) % 7; // la semana empieza en lunes
        let html = '<div class="col"></div>'.repeat(desfase);

        Object.values(dias).forEach((d) => {
            const numero = Number(d.fecha.slice(8, 10));
            const elegido = diaElegido === d.fecha;
            const clase = elegido ? 'btn-success' : (d.hay_cupo ? 'btn-outline-success' : 'btn-light text-muted');
            html += `<div class="col"><button type="button" class="btn btn-sm w-100 ${clase}" data-dia="${d.fecha}" ${d.hay_cupo ? '' : 'disabled'}>${numero}</button></div>`;
        });

        rejilla.innerHTML = html;
        pintarTurnos(dias);
    };

    const pintarTurnos = (dias) => {
        const caja = document.getElementById('listaTurnos');
        const dia = diaElegido ? dias[diaElegido] : null;

        if (!dia) {
            caja.innerHTML = '<p class="small text-muted mb-0">Escoge un día para ver los turnos disponibles.</p>';
            return;
        }

        caja.innerHTML = `<div class="small fw-semibold mb-2">Turnos del ${esc(dia.fecha)}</div>` + dia.turnos.map((t) => {
            let nota = `quedan ${t.disponibles}`;
            if (t.motivo && t.cupo === 0) nota = esc(t.motivo);
            else if (t.disponibles === 0) nota = 'agotado';
            else if (!t.disponible) nota = 'ya no hay tiempo de preparación';

            return `
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="turno_radio" id="turno${t.turno_id}" value="${t.turno_id}"
                           ${t.disponible ? '' : 'disabled'} ${String(t.turno_id) === campo('turno_entrega_id').value ? 'checked' : ''}>
                    <label class="form-check-label ${t.disponible ? '' : 'text-muted'}" for="turno${t.turno_id}">
                        ${esc(t.nombre)} · ${t.hora_inicio} a ${t.hora_fin} <span class="small">(${nota})</span>
                    </label>
                </div>`;
        }).join('');
    };

    document.getElementById('calendarioDias').addEventListener('click', async (e) => {
        const boton = e.target.closest('[data-dia]');
        if (!boton) return;

        diaElegido = boton.dataset.dia;
        campo('fecha_entrega').value = diaElegido;
        campo('turno_entrega_id').value = ''; // al cambiar de día hay que escoger turno otra vez
        await pintarCalendario();
    });

    document.getElementById('listaTurnos').addEventListener('change', (e) => {
        if (e.target.name === 'turno_radio') campo('turno_entrega_id').value = e.target.value;
    });

    document.getElementById('mesAnterior').addEventListener('click', () => {
        mesActual = new Date(mesActual.getFullYear(), mesActual.getMonth() - 1, 1);
        pintarCalendario();
    });
    document.getElementById('mesSiguiente').addEventListener('click', () => {
        mesActual = new Date(mesActual.getFullYear(), mesActual.getMonth() + 1, 1);
        pintarCalendario();
    });

    const aplicarMetodo = () => {
        const m = metodo();
        document.getElementById('pagoTarjeta').classList.toggle('d-none', m?.dataset.slug !== 'tarjeta');
        document.getElementById('pagoTransferencia').classList.toggle('d-none', m?.dataset.comprobante !== '1');
        document.getElementById('pagoEfectivo').classList.toggle('d-none', m?.dataset.slug === 'tarjeta' || m?.dataset.comprobante === '1');
    };
    form.querySelectorAll('[name="metodo_pago_id"]').forEach((r) => r.addEventListener('change', aplicarMetodo));

    campo('tarjeta_numero').addEventListener('input', (e) => {
        e.target.value = e.target.value.replace(/\D/g, '').slice(0, 19).replace(/(.{4})/g, '$1 ').trim();
    });
    campo('tarjeta_vence').addEventListener('input', (e) => {
        const digitos = e.target.value.replace(/\D/g, '').slice(0, 4);
        e.target.value = digitos.length > 2 ? `${digitos.slice(0, 2)}/${digitos.slice(2)}` : digitos;
    });
    campo('rtn').addEventListener('input', (e) => { e.target.value = e.target.value.replace(/\D/g, '').slice(0, 14); });

    const pasoDelCampo = (nombre) => {
        if (['rtn', 'nombre_facturacion'].includes(nombre)) return 2;
        if (/^(metodo_pago_id|tarjeta_|comprobante)/.test(nombre)) return 3;
        return 1;
    };

    form.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        limpiarErrores();

        const boton = document.getElementById('botonConfirmar');
        boton.disabled = true;
        boton.textContent = 'Procesando…';

        const envio = new FormData(form);
        envio.delete('turno_radio');
        if (tipo() === 'retiro_tienda') {
            ['zona_id', 'direccion_entrega', 'guardar_direccion', 'alias_direccion', 'es_sorpresa'].forEach((n) => envio.delete(n));
        }
        const m = metodo();
        if (m?.dataset.slug !== 'tarjeta') ['tarjeta_numero', 'tarjeta_vence', 'tarjeta_cvv'].forEach((n) => envio.delete(n));
        if (m?.dataset.comprobante !== '1') envio.delete('comprobante');

        try {
            const respuesta = await zafiroFetch.post(urls.checkout, envio);
            window.location.href = respuesta.datos.url;
        } catch (error) {
            boton.disabled = false;
            boton.textContent = 'Confirmar pedido';

            if (error.estado === 422) {
                const errores = error.datos?.errors ?? {};
                const nombres = Object.keys(errores);

                nombres.forEach((n) => pintarError(n, errores[n][0]));
                if (errores.carrito) avisar(errores.carrito[0]);

                const primero = nombres.find((n) => n !== 'carrito');
                if (primero) mostrarPaso(pasoDelCampo(primero));

                if (errores.turno_entrega_id || errores.fecha_entrega) {
                    Object.keys(cacheMeses).forEach((k) => delete cacheMeses[k]);
                    campo('turno_entrega_id').value = '';
                    pintarCalendario();
                }
            } else if (error.estado === 429) {
                avisar('Demasiados intentos. Espera un minuto y vuelve a probar.');
            } else {
                avisar(error.datos?.message ?? 'No se pudo crear el pedido. Intenta de nuevo.');
            }
        }
    });


    aplicarMetodo();
    aplicarTipo();
    pintarCalendario();
    mostrarPaso(1);
})();
