(() => {
    const raiz = document.getElementById('pedidos-admin');
    if (!raiz || typeof window.zafiroFetch !== 'function') return;

    const urlListar = raiz.dataset.urlListar;
    const urlCancelarBase = raiz.dataset.urlCancelarBase;
    const cuerpo = document.querySelector('#tabla-pedidos tbody');
    const alerta = document.getElementById('alerta-pedidos');
    const buscar = document.getElementById('filtro-buscar');
    const filtroEstado = document.getElementById('filtro-estado');
    const btnLimpiar = document.getElementById('btn-limpiar');

    const modalEl = document.getElementById('modalCancelar');
    const modal = new bootstrap.Modal(modalEl);
    const texto = document.getElementById('texto-cancelar');
    const motivo = document.getElementById('motivo-cancelacion');
    const errorMotivo = document.getElementById('error-motivo');
    const btnConfirmar = document.getElementById('btn-confirmar-cancelar');

    let pedidos = [];
    let pedidoActual = null;

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (m) => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
    const money = (n) => 'L ' + Number(n || 0).toLocaleString('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const badge = (slug, nombre) => {
        const map = { pendiente: 'warning', en_armado: 'primary', listo_para_entregar: 'info', cancelado: 'secondary' };
        return `<span class="badge text-bg-${map[slug] || 'secondary'}">${esc(nombre || slug)}</span>`;
    };

    const mostrarAlerta = (tipo, mensaje) => {
        alerta.innerHTML = `<div class="alert alert-${tipo} alert-dismissible fade show" role="alert">${esc(mensaje)}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
    };

    const render = () => {
        const q = buscar.value.trim().toLowerCase();
        const estado = filtroEstado.value;
        btnLimpiar.hidden = !(q || estado);
        const visibles = pedidos.filter((p) => {
            const coincideQ = !q || `${p.codigo} ${p.cliente}`.toLowerCase().includes(q);
            const coincideEstado = !estado || p.estado === estado;
            return coincideQ && coincideEstado;
        });

        if (!visibles.length) {
            cuerpo.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No hay pedidos con esos filtros.</td></tr>';
            return;
        }

        cuerpo.innerHTML = visibles.map((p) => `
            <tr class="${p.estado === 'cancelado' ? 'text-muted' : ''}">
                <td>
                    <div class="fw-semibold">${esc(p.codigo)}</div>
                    <div class="small text-muted">${p.paga_efectivo ? 'Pago en efectivo pendiente' : (p.vencido ? 'Plazo vencido' : '—')}</div>
                </td>
                <td>${esc(p.cliente)}</td>
                <td>
                    <div>${esc(p.tienda || '-')}</div>
                    <div class="small text-muted">${p.tipo_entrega === 'domicilio' ? 'Domicilio' : 'Recoger en tienda'}${p.fecha_entrega ? ` · ${esc(p.fecha_entrega)}` : ''}</div>
                </td>
                <td class="fw-semibold">${money(p.total)}</td>
                <td>
                    ${badge(p.estado, p.estado_nombre)}
                    ${p.motivo_cancelacion ? `<div class="small text-muted mt-1">${esc(p.motivo_cancelacion)}</div>` : ''}
                </td>
                <td>
                    ${p.cancelable ? `<button type="button" class="emp-accion emp-accion-desactivar" data-cancelar="${p.id}" title="Cancelar pedido"><i class="bi bi-x-circle"></i></button>` : '<span class="text-muted small">—</span>'}
                </td>
            </tr>`).join('');
    };

    const cargar = async () => {
        cuerpo.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Cargando pedidos...</td></tr>';
        try {
            const datos = await window.zafiroFetch.get(urlListar);
            pedidos = datos.datos || [];
            render();
        } catch (error) {
            cuerpo.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">No se pudieron cargar los pedidos.</td></tr>';
            mostrarAlerta('danger', error.message || 'No se pudieron cargar los pedidos.');
        }
    };

    const abrirCancelar = (id) => {
        pedidoActual = pedidos.find((p) => String(p.id) === String(id));
        if (!pedidoActual) return;
        texto.textContent = `Vas a cancelar el pedido ${pedidoActual.codigo} de ${pedidoActual.cliente}. Esta acción libera el cupo.`;
        motivo.value = '';
        motivo.classList.remove('is-invalid');
        errorMotivo.textContent = '';
        modal.show();
    };

    const cancelar = async () => {
        if (!pedidoActual) return;
        btnConfirmar.disabled = true;
        errorMotivo.textContent = '';
        motivo.classList.remove('is-invalid');
        try {
            const datos = await window.zafiroFetch.patch(`${urlCancelarBase}/${pedidoActual.id}/cancelar`, { motivo: motivo.value.trim() });
            modal.hide();
            mostrarAlerta('success', datos.mensaje || 'Pedido cancelado.');
            await cargar();
        } catch (error) {
            const msg = error.datos?.errors?.motivo?.[0] || error.datos?.message || error.message || 'No se pudo cancelar.';
            errorMotivo.textContent = msg;
            motivo.classList.add('is-invalid');
        } finally {
            btnConfirmar.disabled = false;
        }
    };

    cuerpo.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-cancelar]');
        if (btn) abrirCancelar(btn.dataset.cancelar);
    });
    btnConfirmar.addEventListener('click', cancelar);
    buscar.addEventListener('input', render);
    filtroEstado.addEventListener('change', render);
    btnLimpiar.addEventListener('click', () => { buscar.value = ''; filtroEstado.value = ''; render(); });

    cargar();
})();
