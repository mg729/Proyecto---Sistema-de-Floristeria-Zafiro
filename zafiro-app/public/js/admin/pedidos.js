(() => {
    const tabla = document.getElementById('tablaPedidos');
    if (!tabla) return;

    const cuerpo = tabla.querySelector('tbody');
    const form = document.getElementById('formCancelar');
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCancelar'));
    const errorCancelar = document.getElementById('errorCancelar');
    let pedidos = [];
    let idACancelar = null;

    const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
    ));
    const dinero = (n) => 'L ' + Number(n).toLocaleString('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const alerta = (mensaje, tipo = 'success') => {
        document.getElementById('alertaAgenda').innerHTML = `<div class="alert alert-${tipo} alert-dismissible fade show" role="alert">${esc(mensaje)}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div>`;
    };

    const insignia = (p) => {
        const colores = { pendiente: 'secondary', en_armado: 'primary', listo_para_entregar: 'warning text-dark', cancelado: 'danger' };
        const texto = p.estado === 'listo_para_entregar' ? 'Esperando pago' : p.estado_nombre;
        return `<span class="badge bg-${colores[p.estado] ?? 'secondary'}">${esc(texto)}</span>`;
    };

    const plazo = (p) => {
        if (p.estado === 'cancelado') return `<span class="small text-muted">${esc(p.motivo_cancelacion ?? '')}</span>`;
        if (p.paga_efectivo) return '<span class="badge bg-info text-dark">Paga en efectivo al entregar</span>';
        if (!p.fecha_limite_pago) return '<span class="text-muted">—</span>';
        return `${esc(p.fecha_limite_pago)} ${p.vencido ? '<span class="badge bg-danger ms-1">Vencido</span>' : ''}`;
    };

    const pintar = () => {
        const texto = document.getElementById('filtroBuscar').value.trim().toLowerCase();
        const estado = document.getElementById('filtroEstado').value;

        const filtrados = pedidos.filter((p) => {
            if (estado && p.estado !== estado) return false;
            return !texto || `${p.codigo} ${p.cliente} ${p.tienda}`.toLowerCase().includes(texto);
        });

        if (!filtrados.length) {
            cuerpo.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Sin resultados.</td></tr>';
            return;
        }

        cuerpo.innerHTML = filtrados.map((p) => `
            <tr>
                <td><strong>${esc(p.codigo)}</strong><div class="small text-muted">${esc(p.tienda)}</div></td>
                <td>${esc(p.cliente)}</td>
                <td>${p.tipo_entrega === 'retiro_tienda' ? 'Retiro' : 'Domicilio'} · ${esc(p.fecha_entrega ?? '—')}</td>
                <td>${insignia(p)}</td>
                <td>${plazo(p)}</td>
                <td class="text-end">${dinero(p.total)}</td>
                <td class="text-end text-nowrap">
                    ${p.cancelable ? `<button type="button" class="btn btn-sm btn-danger" data-cancelar="${p.id}" data-codigo="${esc(p.codigo)}">Cancelar</button>` : ''}
                </td>
            </tr>`).join('');
    };

    const cargar = async () => {
        try {
            pedidos = (await zafiroFetch.get(tabla.dataset.url)).datos;
            pintar();
        } catch (error) {
            cuerpo.innerHTML = '<tr><td colspan="7" class="text-center text-danger">No se pudo cargar la lista.</td></tr>';
        }
    };

    ['input', 'change'].forEach((ev) => {
        document.getElementById('filtroBuscar').addEventListener(ev, pintar);
        document.getElementById('filtroEstado').addEventListener(ev, pintar);
    });

    cuerpo.addEventListener('click', (e) => {
        const boton = e.target.closest('[data-cancelar]');
        if (!boton) return;
        idACancelar = boton.dataset.cancelar;
        document.getElementById('tituloCancelar').textContent = `Cancelar pedido ${boton.dataset.codigo}`;
        form.reset();
        errorCancelar.textContent = '';
        modal.show();
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorCancelar.textContent = '';
        const boton = document.getElementById('btnConfirmarCancelar');
        boton.disabled = true;

        try {
            const r = await zafiroFetch(`${tabla.dataset.url}/${idACancelar}/cancelar`, {
                method: 'PATCH',
                body: { motivo: form.motivo.value },
            });
            modal.hide();
            alerta(r.mensaje, 'warning');
            await cargar();
        } catch (error) {
            const errores = error.datos?.errors ?? {};
            errorCancelar.textContent = Object.values(errores)[0]?.[0] ?? error.datos?.message ?? 'No se pudo cancelar.';
        } finally {
            boton.disabled = false;
        }
    });

    cargar();
})();
