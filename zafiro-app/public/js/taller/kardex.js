/**
 * I5 - Kardex: movimientos de inventario con filtros y paginación de 25 en 25.
 */
document.addEventListener('DOMContentLoaded', () => {
    const tabla = document.getElementById('tablaKardex');
    const filtros = {
        tienda_id: document.getElementById('filtroTienda'),
        insumo_id: document.getElementById('filtroInsumo'),
        tipo: document.getElementById('filtroTipo'),
        buscar: document.getElementById('filtroBuscar'),
    };
    const anterior = document.getElementById('btnAnterior');
    const siguiente = document.getElementById('btnSiguiente');
    // Las entradas suman (verde); consumos, mermas y ajustes negativos restan (rojo)
    const tipos = {
        entrada_compra: ['Entrada por compra', 'tl-chip-verde', '+'],
        ajuste_positivo: ['Ajuste positivo', 'tl-chip-verde', '+'],
        consumo_armado: ['Consumo por receta', 'tl-chip-amarillo', '−'],
        merma: ['Merma', 'tl-chip-rojo', '−'],
        ajuste_negativo: ['Ajuste negativo', 'tl-chip-rojo', '−'],
    };
    let pagina = 1;

    async function cargar() {
        const parametros = new URLSearchParams({ page: pagina });
        Object.entries(filtros).forEach(([nombre, campo]) => {
            if (campo.value.trim()) parametros.set(nombre, campo.value.trim());
        });

        try {
            const respuesta = await Zafiro.enviarJson(`${tabla.dataset.url}?${parametros}`);
            pintar(respuesta.data);
            document.getElementById('textoPagina').textContent = `Página ${respuesta.current_page} de ${respuesta.last_page} · ${respuesta.total} movimientos`;
            anterior.disabled = respuesta.current_page <= 1;
            siguiente.disabled = respuesta.current_page >= respuesta.last_page;
        } catch (error) {
            Zafiro.mostrarAlerta(error.mensaje, 'danger');
        }
    }

    function pintar(movimientos) {
        if (movimientos.length === 0) {
            tabla.innerHTML = '<tr><td colspan="8" class="text-center py-4">No hay movimientos con este filtro.</td></tr>';
            return;
        }

        tabla.innerHTML = movimientos.map((m) => {
            const [texto, chip, signo] = tipos[m.tipo] ?? [m.tipo, '', ''];
            return `
                <tr>
                    <td class="text-nowrap">${String(m.created_at).slice(0, 16)}</td>
                    <td>${Zafiro.escaparHtml(m.tienda)}</td>
                    <td>${Zafiro.escaparHtml(m.insumo)}</td>
                    <td class="small">${Zafiro.escaparHtml(m.codigo_lote)}</td>
                    <td><span class="tl-chip ${chip}">${texto}</span></td>
                    <td class="text-end text-nowrap">${signo}${Zafiro.cantidad(m.cantidad)} ${Zafiro.escaparHtml(m.unidad ?? '')}</td>
                    <td class="small">${Zafiro.escaparHtml(m.motivo ?? '')}</td>
                    <td class="small">${Zafiro.escaparHtml(m.empleado || '—')}</td>
                </tr>`;
        }).join('');
    }

    // Al cambiar un filtro se vuelve a la página 1
    Object.values(filtros).forEach((campo) => campo.addEventListener('change', () => { pagina = 1; cargar(); }));
    filtros.buscar.addEventListener('input', Zafiro.esperar(() => { pagina = 1; cargar(); }));
    anterior.addEventListener('click', () => { pagina -= 1; cargar(); });
    siguiente.addEventListener('click', () => { pagina += 1; cargar(); });
    cargar();
});
