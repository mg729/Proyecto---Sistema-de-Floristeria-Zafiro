
const $ = (s) => document.querySelector(s);
const REDUCIDO = matchMedia('(prefers-reduced-motion: reduce)').matches;
const fmt = (n) => `L ${dinero(n)}`;
const colorSeguro = (hex, otro) => (/^#[0-9A-Fa-f]{6}$/.test(hex ?? '') ? hex : otro);
const FORMAS_BASE = {
    jarron:  { mat: 'cristal', cap: 12, facets: 14, thick: .03, swatch: '#d3ece8', stroke: '#5f9c95',
               pts: [[.30, 0], [.34, .05], [.36, .45], [.43, 1.0], [.55, 1.5], [.60, 1.62]] },
    canasta: { mat: 'mimbre', cap: 16, thick: .05, spread: 1.16, swatch: '#cda56c', stroke: '#7d5a2c',
               pts: [[.60, 0], [.64, .05], [.74, .45], [.82, .82], [.84, .88]] },
    caja:    { mat: 'caja', cap: 14, thick: .03, spread: 1.1, swatch: '#F8CDD4', stroke: '#C4455A',
               pts: [[.66, 0], [.68, .02], [.68, .70], [.71, .72], [.71, .84]] },
    centro:  { mat: 'gres', cap: 10, thick: .04, spread: 1.25, swatch: '#f1ebdf', stroke: '#9b8b70',
               pts: [[.30, 0], [.42, .04], [.70, .18], [.92, .34], [.95, .38]] },
    ramo:    { mat: 'kraft', cap: 18, facets: 10, thick: .015, spread: .95, swatch: '#e3c79d', stroke: '#9c7a4a',
               pts: [[.05, 0], [.18, .3], [.42, .95], [.62, 1.4], [.72, 1.55]] },
};

const FORMA_POR_CLAVE = {
    base_jarron: 'jarron', base_canasta: 'canasta', base_caja_sombrerera: 'caja', base_centro_mesa: 'centro', base_ramo: 'ramo',
    flor_rosa: 'rose', flor_clavel: 'rose', flor_girasol: 'sunflower', flor_tulipan: 'tulip',
    flor_margarita: 'daisy', flor_gerbera: 'daisy',
    follaje_eucalipto: 'eucalyptus', follaje_helecho: 'fern', follaje_ruscus: 'fern',
};
const FORMA_POR_SKU = {
    JAR: 'jarron', CAN: 'canasta', CAJ: 'caja', CEN: 'centro', ENV: 'ramo',
    ROS: 'rose', CLA: 'rose', GIR: 'sunflower', LIR: 'lily', ORQ: 'lily', AST: 'lily', TUL: 'tulip',
    CRI: 'daisy', GER: 'daisy', HOR: 'hydrangea', PAN: 'gyp',
    EUC: 'eucalyptus', OLI: 'eucalyptus', PIT: 'eucalyptus', HEL: 'fern', ESP: 'fern', RUS: 'fern', MON: 'monstera',
};
const ASPECTO = {
    rose:       { role: 1, leaf: true, scale: 1.12, face: .3 },
    sunflower:  { role: 0, leaf: true, scale: 1.05, lift: .06, face: .95 },
    lily:       { role: 0, leaf: true, scale: 1.05, face: .5 },
    tulip:      { role: 1, leaf: true, scale: 1.2, lift: -.02, face: .15 },
    daisy:      { role: 2, scale: 1.2, lift: -.02, face: .6 },
    hydrangea:  { role: 0, leaf: true, scale: 1.0, face: .4 },
    gyp:        { role: 3, thin: true, scale: 1.2, lift: -.06, face: .2 },
    eucalyptus: { role: 3, thin: true, scale: 1.05, lift: -.22, face: .35 },
    fern:       { role: 3, thin: true, scale: 1.1, lift: -.25, face: .5 },
    monstera:   { role: 3, thin: true, scale: 1.0, lift: -.3, face: .7 },
};
const COLOR_POR_DEFECTO = { flores: '#C4455A', follajes: '#4f8f45' };
const ICONO_COMP = { chocolates: 'bi-box2-heart', osito: 'bi-emoji-smile', globo: 'bi-balloon-heart' };

function formaDe(insumo, porDefecto) {
    const clave = insumo.modelo?.clave_procedural;
    if (clave && FORMA_POR_CLAVE[clave]) return FORMA_POR_CLAVE[clave];
    const codigo = (insumo.sku ?? '').split('-')[1];
    return FORMA_POR_SKU[codigo] ?? porDefecto;
}


function extra3d(insumo) {
    const n = insumo.nombre.toLowerCase();
    if (n.includes('chocolate')) return 'chocolates';
    if (n.includes('peluche') || n.includes('oso')) return 'osito';
    if (n.includes('globo')) return 'globo';
    if (n.includes('vino')) return 'vino';
    return null;
}
const catalogo = { bases: [], flores: [], follajes: [], complementos: [] };
const INS = {};                                         // id → insumo
const estado = { base: null, stems: [], comps: {} };    // stems: [{ uid, id }] · comps[id] = cantidad
const bus = new EventTarget();
let uid = 1;

function preparar(datos) {
    catalogo.bases = datos.bases ?? [];
    catalogo.flores = datos.flores ?? [];
    catalogo.follajes = datos.follajes ?? [];
    catalogo.complementos = datos.complementos ?? [];

    for (const b of catalogo.bases) {
        b.forma = formaDe(b, 'jarron');
        if (!FORMAS_BASE[b.forma]) b.forma = 'jarron';
        INS[b.id] = b;
    }
    for (const grupo of ['flores', 'follajes']) {
        for (const i of catalogo[grupo]) {
            let kind = formaDe(i, grupo === 'flores' ? 'rose' : 'fern');
            if (!ASPECTO[kind]) kind = grupo === 'flores' ? 'rose' : 'fern';
            i.def = { id: i.id, kind, color: colorSeguro(i.color_hex, COLOR_POR_DEFECTO[grupo]), ...ASPECTO[kind] };
            INS[i.id] = i;
        }
    }
    for (const c of catalogo.complementos) {
        c.extra = extra3d(c);
        INS[c.id] = c;
    }

    const jarron = catalogo.bases.find((b) => b.forma === 'jarron');
    estado.base = (jarron ?? catalogo.bases[0])?.id ?? null;
}

const capacidad = () => FORMAS_BASE[INS[estado.base]?.forma]?.cap ?? 12;
const cuenta = () => estado.stems.reduce((m, s) => ((m[s.id] = (m[s.id] || 0) + 1), m), {});
function iconoBase(forma) {
    const v = FORMAS_BASE[forma];
    const der = v.pts.map(([x, y]) => `${x.toFixed(3)} ${(-y).toFixed(3)}`);
    const izq = [...v.pts].reverse().map(([x, y]) => `${(-x).toFixed(3)} ${(-y).toFixed(3)}`);
    const d = `M0 0L${der.join('L')}L${izq.join('L')}Z`;
    return `<svg viewBox="-1 -1.72 2 1.8" aria-hidden="true"><path d="${d}" fill="${v.swatch}" stroke="${v.stroke}" stroke-width=".045" stroke-linejoin="round"/></svg>`;
}

function iconoFlor(kind, color) {
    const anillo = (n, d, relleno, extra = '', giro = 0) => Array.from({ length: n }, (_, i) =>
        `<path d="${d}" fill="${relleno}" ${extra} transform="rotate(${giro + (i * 360) / n})"/>`).join('');
    const redondo = 'M0 0C-5 -3 -5.2 -10 0 -11C5.2 -10 5 -3 0 0Z';
    const punta = 'M0 0C-3.2 -4 -2.6 -9 0 -12C2.6 -9 3.2 -4 0 0Z';
    const cinta = 'M0 -2C-1.7 -4 -1.7 -10 0 -11C1.7 -10 1.7 -4 0 -2Z';
    const borde = 'stroke="rgba(0,0,0,.2)" stroke-width=".7"';
    let d = '';

    switch (kind) {
        case 'rose':
            d = anillo(5, redondo, color, borde) + `<circle r="5.2" fill="${color}" ${borde}/>`
              + '<path d="M-2.4 .6c-.2-2.4 2.8-3.2 3.8-1.2.8 1.8-.8 3.4-2.6 2.9" fill="none" stroke="rgba(0,0,0,.35)" stroke-width="1" stroke-linecap="round"/>';
            break;
        case 'sunflower':
            d = anillo(12, punta, color, borde) + '<circle r="4.6" fill="#4a2b12"/><circle r="2.6" fill="#6b4a1b"/>';
            break;
        case 'lily':
            d = anillo(6, punta, color, borde, 30) + '<circle r="1.6" fill="#cfe08a"/>';
            break;
        case 'tulip':
            d = `<path d="M0 11V2" stroke="#4b7a36" stroke-width="1.6"/><path d="M-6.5 -7C-7 0 -4 3.5 0 3.5S7 0 6.5 -7L3.2 -3.6 0 -9 -3.2 -3.6Z" fill="${color}" ${borde}/>`;
            break;
        case 'daisy':
            d = anillo(14, cinta, color, borde) + '<circle r="3.4" fill="#6b4a1b"/>';
            break;
        case 'hydrangea':
            d = [[0, 0], [-4, -3], [4, -3], [-5, 3], [5, 3], [0, -6], [0, 6], [-7, 0], [7, 0]]
                .map(([x, y]) => `<circle cx="${x}" cy="${y}" r="3.4" fill="${color}" ${borde}/>`).join('');
            break;
        case 'gyp':
            d = '<path d="M0 11V3M0 4L-5 -3M0 4L5 -3M0 3L0 -5" stroke="#7c9a5b" stroke-width=".9" fill="none"/>'
              + [[-5, -4], [5, -4], [0, -6], [-7, -1], [7, -1], [-2.5, -8.5], [2.5, -8.5], [-3, -3], [3, -3], [0, -2]]
                .map(([x, y]) => `<circle cx="${x}" cy="${y}" r="2.1" fill="${color}" stroke="rgba(0,0,0,.3)" stroke-width=".5"/>`).join('');
            break;
        case 'eucalyptus':
            d = '<path d="M-1 11C1 4 -1 -3 2 -11" fill="none" stroke="#6e5f58" stroke-width="1.2"/>'
              + [[-4.6, 6, 4.2], [3.6, -1, 3.8], [-2, -7.5, 3.2]]
                .map(([x, y, r]) => `<circle cx="${x}" cy="${y}" r="${r}" fill="${color}" ${borde}/>`).join('');
            break;
        case 'fern':
            d = `<path d="M0 11V-11" stroke="${color}" stroke-width="1.2"/>`
              + [-8, -4, 0, 4, 8].map((y) => `<path d="M0 ${y}L-6 ${y - 3}M0 ${y}L6 ${y - 3}" stroke="${color}" stroke-width="2.2" stroke-linecap="round"/>`).join('');
            break;
        case 'monstera':
            d = `<path d="M0 11V4" stroke="${color}" stroke-width="1.4"/><path d="M0 4C-10 2 -10 -10 0 -11C10 -10 10 2 0 4Z" fill="${color}" ${borde}/>`
              + '<path d="M0 4V-10M0 -2L-6 -5M0 -2L6 -5M0 -6L-5 -9M0 -6L5 -9" stroke="rgba(255,255,255,.55)" stroke-width=".9"/>';
            break;
    }
    return `<svg viewBox="-12 -12 24 24" aria-hidden="true">${d}</svg>`;
}
const contador = (i, tipo = '') => `
    <span class="cr-contador">
        <button type="button" data-accion="menos" data-id="${i.id}" ${tipo} aria-label="Quitar ${escaparHtml(i.nombre)}">−</button>
        <output>0</output>
        <button type="button" data-accion="mas" data-id="${i.id}" ${tipo} aria-label="Agregar ${escaparHtml(i.nombre)}">+</button>
    </span>`;

const filaTallo = (i) => `
    <li class="cr-item" id="crFila${i.id}">
        <span class="cr-icono">${iconoFlor(i.def.kind, i.def.color)}</span>
        <span><b>${escaparHtml(i.nombre)}</b><small>${fmt(i.precio)} c/u</small></span>
        ${contador(i)}
    </li>`;

const filaComplemento = (i) => `
    <li class="cr-item" id="crFila${i.id}">
        <span class="cr-icono"><i class="bi ${ICONO_COMP[i.extra] ?? 'bi-gift'}"></i></span>
        <span><b>${escaparHtml(i.nombre)}</b><small>${fmt(i.precio)}</small></span>
        ${contador(i, 'data-tipo="comp"')}
    </li>`;

const vacio = (texto) => `<li class="small">${texto}</li>`;

function pintarListas() {
    $('#crBases').innerHTML = catalogo.bases.map((b) => `
        <label class="cr-opcion" for="crBase${b.id}">
            <input type="radio" name="crBase" id="crBase${b.id}" value="${b.id}"${b.id === estado.base ? ' checked' : ''}>
            ${iconoBase(b.forma)}
            <span><b>${escaparHtml(b.nombre)}</b><small>${fmt(b.precio)}</small><small>hasta ${FORMAS_BASE[b.forma].cap} tallos</small></span>
        </label>`).join('');

    $('#crFlores').innerHTML = catalogo.flores.map(filaTallo).join('') || vacio('No hay flores disponibles.');
    $('#crFollajes').innerHTML = catalogo.follajes.map(filaTallo).join('') || vacio('No hay follajes disponibles.');
    $('#crComplementos').innerHTML = catalogo.complementos.map(filaComplemento).join('') || vacio('No hay complementos disponibles.');
}
let avisoT;
function aviso(texto) {
    const t = $('#crAviso');
    t.textContent = texto;
    t.classList.add('cr-ver');
    clearTimeout(avisoT);
    avisoT = setTimeout(() => t.classList.remove('cr-ver'), 2600);
}

function sacudir() {
    const m = $('#crMedidor');
    m.classList.remove('cr-sacudir');
    void m.offsetWidth;
    m.classList.add('cr-sacudir');
}

function emitir() {
    render();
    bus.dispatchEvent(new Event('cambio'));
}

function agregar(id, quieto = false) {
    const ins = INS[id], ya = cuenta()[id] ?? 0, max = ins.max_por_diseno ?? 99;
    if (estado.stems.length >= capacidad()) {
        if (!quieto) { aviso(`Esta base admite hasta ${capacidad()} tallos. Quita uno o cambia de base.`); sacudir(); }
        return false;
    }
    if (ya >= max) {
        if (!quieto) aviso(`Máximo ${max} de ${ins.nombre} por diseño.`);
        return false;
    }
    estado.stems.push({ uid: uid++, id });
    emitir();
    return true;
}

function quitar(id) {
    for (let i = estado.stems.length - 1; i >= 0; i--) {
        if (estado.stems[i].id === id) { estado.stems.splice(i, 1); emitir(); return; }
    }
}

function cambiarComplemento(id, delta) {
    const ins = INS[id], actual = estado.comps[id] ?? 0, max = ins.max_por_diseno ?? 99, nuevo = actual + delta;
    if (nuevo > max) { aviso(`Máximo ${max} de ${ins.nombre} por diseño.`); return; }
    if (nuevo <= 0) delete estado.comps[id]; else estado.comps[id] = nuevo;
    emitir();
}

let armado = null;
const parar = () => { clearInterval(armado); armado = null; };

function sugerido() {
    parar();
    estado.stems = [];
    emitir();

    const preferir = (lista, skus, n) => {
        const elegidos = skus.map((s) => lista.find((i) => i.sku === s)).filter(Boolean);
        return (elegidos.length ? elegidos : lista).slice(0, n);
    };
    const flores = preferir(catalogo.flores, ['FLR-ROS-ROJ', 'FLR-LIR-BLA', 'FLR-ROS-ROS', 'FLR-PAN-BLA'], 4);
    const follajes = preferir(catalogo.follajes, ['FOL-EUC-VER', 'FOL-RUS-VER'], 2);
    if (!flores.length && !follajes.length) return;

    const total = Math.min(capacidad(), 12), receta = [];
    for (let i = 0; receta.length < total; i++) {
        if (follajes.length && (i % 3 === 2 || !flores.length)) receta.push(follajes[Math.floor(i / 3) % follajes.length].id);
        else receta.push(flores[i % flores.length].id);
    }

    let k = 0;
    armado = setInterval(() => {
        if (k >= receta.length) return parar();
        agregar(receta[k++], true);
    }, REDUCIDO ? 0 : 120);
}
function lineas() {
    const ls = [], c = cuenta(), base = INS[estado.base];
    if (base) ls.push({ texto: `Base · ${base.nombre}`, monto: base.precio });
    for (const i of [...catalogo.flores, ...catalogo.follajes]) {
        if (c[i.id]) ls.push({ texto: `${i.nombre} × ${c[i.id]}`, monto: i.precio * c[i.id] });
    }
    for (const i of catalogo.complementos) {
        const k = estado.comps[i.id];
        if (k) ls.push({ texto: k > 1 ? `${i.nombre} × ${k}` : i.nombre, monto: i.precio * k });
    }
    return ls;
}

const sumar = (ls) => Math.round(ls.reduce((a, l) => a + l.monto, 0) * 100) / 100;
const htmlLineas = (ls) => ls.map((l) => `<li><span>${escaparHtml(l.texto)}</span><span>${fmt(l.monto)}</span></li>`).join('');

function render() {
    const c = cuenta(), n = estado.stems.length, max = capacidad(), lleno = n >= max;

    for (const i of [...catalogo.flores, ...catalogo.follajes]) {
        const k = c[i.id] ?? 0, fila = document.getElementById(`crFila${i.id}`);
        fila.querySelector('output').textContent = k;
        fila.classList.toggle('cr-activo', k > 0);
        fila.querySelector('[data-accion="menos"]').disabled = k === 0;
        fila.querySelector('[data-accion="mas"]').disabled = lleno || k >= (i.max_por_diseno ?? 99);
    }
    for (const i of catalogo.complementos) {
        const k = estado.comps[i.id] ?? 0, fila = document.getElementById(`crFila${i.id}`);
        fila.querySelector('output').textContent = k;
        fila.classList.toggle('cr-activo', k > 0);
        fila.querySelector('[data-accion="menos"]').disabled = k === 0;
        fila.querySelector('[data-accion="mas"]').disabled = k >= (i.max_por_diseno ?? 99);
    }

    $('#crMedidorCuenta').textContent = `${n} / ${max} tallos`;
    $('#crMedidorTexto').textContent = lleno ? 'Base llena' : 'Capacidad de la base';
    $('#crMedidor').classList.toggle('cr-lleno', lleno);
    $('#crCasillas').innerHTML = Array.from({ length: max }, (_, i) => {
        const s = estado.stems[i];
        return `<i${s ? ` style="background:${INS[s.id].def.color};box-shadow:inset 0 0 0 1px rgba(0,0,0,.12)"` : ''}></i>`;
    }).join('');
    $('#crQuitarUltima').disabled = $('#crVaciar').disabled = n === 0;

    const ls = lineas(), total = sumar(ls);
    $('#crLineas').innerHTML = htmlLineas(ls);
    $('#crDesglose').textContent = `Desglose · ${ls.length} ${ls.length === 1 ? 'concepto' : 'conceptos'}`;
    $('#crTotal').textContent = fmt(total);
    $('#crPildora').textContent = `${n} ${n === 1 ? 'tallo' : 'tallos'} · ${fmt(total)}`;
}
document.querySelector('.cr-panel').addEventListener('click', (e) => {
    const b = e.target.closest('button[data-accion]');
    if (!b) return;
    parar();
    const id = Number(b.dataset.id);
    if (b.dataset.tipo === 'comp') cambiarComplemento(id, b.dataset.accion === 'mas' ? 1 : -1);
    else if (b.dataset.accion === 'mas') agregar(id);
    else quitar(id);
});

$('#crBases').addEventListener('change', (e) => {
    parar();
    estado.base = Number(e.target.value);
    const c = capacidad();
    if (estado.stems.length > c) {
        const n = estado.stems.length - c;
        estado.stems = estado.stems.slice(0, c);
        aviso(`Se ${n === 1 ? 'quitó 1 tallo' : `quitaron ${n} tallos`}: esta base admite ${c}.`);
    }
    emitir();
});

$('#crSugerido').addEventListener('click', sugerido);
$('#crQuitarUltima').addEventListener('click', () => { parar(); if (estado.stems.length) { estado.stems.pop(); emitir(); } });
$('#crVaciar').addEventListener('click', () => { parar(); estado.stems = []; emitir(); });

$('#crResumen').addEventListener('click', () => {
    const ls = lineas();
    const foto = window.Floral3D?.snapshot?.();
    $('#crModalFoto').hidden = !foto;
    if (foto) $('#crModalImg').src = foto;
    const fecha = new Date().toLocaleDateString('es-HN', { weekday: 'long', day: 'numeric', month: 'long' });
    $('#crModalMeta').textContent = `${estado.stems.length} tallos · ${fecha}`;
    $('#crModalLineas').innerHTML = htmlLineas(ls);
    $('#crModalTotal').textContent = fmt(sumar(ls));
    bootstrap.Modal.getOrCreateInstance($('#crModal')).show();
});

const btnGirar = $('#crGirar');
btnGirar.setAttribute('aria-pressed', String(!REDUCIDO));
btnGirar.addEventListener('click', () => {
    const on = btnGirar.getAttribute('aria-pressed') !== 'true';
    btnGirar.setAttribute('aria-pressed', String(on));
    window.Floral3D?.setAutoRotate(on);
});
$('#crCentrar').addEventListener('click', () => window.Floral3D?.home());
if (matchMedia('(pointer: coarse)').matches) $('#crPista').textContent = 'Desliza para girar · Pellizca para acercar';
const cargando = $('#crCargando');
function fallar(texto) {
    cargando.classList.add('cr-error');
    cargando.classList.remove('cr-listo');
    $('#crCargandoTexto').textContent = texto;
}

async function iniciar() {
    try {
        const respuesta = await enviarJson('/api/creador/catalogo');
        preparar(respuesta.datos);
    } catch (error) {
        fallar(mensajeError(error));
        return;
    }
    if (!catalogo.bases.length) {
        fallar('No hay bases disponibles en el catálogo.');
        return;
    }

    pintarListas();
    render();
    window.Floral = {
        estado, INS, FORMAS_BASE, bus, listo: true,
        ready() { cargando.classList.add('cr-listo'); },
        fail: fallar,
    };
    window.dispatchEvent(new Event('floral:listo'));

    setTimeout(() => {
        if (!window.Floral3D) fallar('No se pudo cargar la vista 3D (usa three.js desde internet). El cotizador sigue funcionando.');
    }, 25000);
}

iniciar();