
const $ = (s) => document.querySelector(s);
const REDUCIDO = matchMedia('(prefers-reduced-motion: reduce)').matches;
const fmt = (n) => `L ${dinero(n)}`;
const colorSeguro = (hex, otro) => (/^#[0-9A-Fa-f]{6}$/.test(hex ?? '') ? hex : otro);
const codigoSku = (sku) => String(sku ?? '').split('-')[1] ?? '';
const BASE_POR_CLAVE = { base_jarron: 'jarron', base_canasta: 'canasta', base_caja_sombrerera: 'caja', base_centro_mesa: 'centro', base_ramo: 'ramo' };
const BASE_POR_FORMATO = { jarron: 'jarron', canasta: 'canasta', 'caja-sombrerera': 'caja', 'centro-de-mesa': 'centro', ramo: 'ramo' };
const BASE_POR_SKU = { JAR: 'jarron', CAN: 'canasta', CAJ: 'caja', CEN: 'centro', ENV: 'ramo' };

const TALLO_POR_CLAVE = {
    flor_rosa: 'rosa', flor_clavel: 'clavel', flor_girasol: 'girasol', flor_tulipan: 'tulipan',
    flor_margarita: 'margarita', flor_gerbera: 'gerbera',
    follaje_eucalipto: 'eucalipto', follaje_helecho: 'helecho', follaje_ruscus: 'ruscus',
};
const TALLO_POR_SKU = {
    ROS: 'rosa', CLA: 'clavel', GIR: 'girasol', LIR: 'lirio', ORQ: 'orquidea', AST: 'astromelia', TUL: 'tulipan',
    CRI: 'crisantemo', GER: 'gerbera', HOR: 'hortensia', PAN: 'paniculata',
    EUC: 'eucalipto', HEL: 'helecho', RUS: 'ruscus', MON: 'monstera', PIT: 'pittosporum', ESP: 'esparraguera', OLI: 'olivo',
};
const TALLOS = ['rosa', 'clavel', 'girasol', 'lirio', 'orquidea', 'astromelia', 'tulipan', 'margarita', 'gerbera', 'crisantemo',
    'hortensia', 'paniculata', 'eucalipto', 'helecho', 'ruscus', 'monstera', 'pittosporum', 'esparraguera', 'olivo'];

const COMP_POR_CLAVE = { comp_lazo: 'lazo', comp_mariposa: 'mariposa', comp_perlas: 'perlas' };
const COMP_POR_SKU = { CHO: 'chocolates', PEL: 'osito', GLO: 'globo', VIN: 'vino' };

const COLOR_POR_DEFECTO = { flores: '#C4455A', follajes: '#4f8f45' };

function claveModelo(insumo) {
    const m = insumo.modelo;
    return m && m.activo !== false ? m.clave_procedural : null;
}

function formaBase(b) {
    return BASE_POR_CLAVE[claveModelo(b)]
        ?? BASE_POR_FORMATO[b.detalle_base?.formato]
        ?? BASE_POR_SKU[codigoSku(b.sku)]
        ?? 'jarron';
}

function formaTallo(i, grupo) {
    const k = TALLO_POR_CLAVE[claveModelo(i)] ?? TALLO_POR_SKU[codigoSku(i.sku)];
    return TALLOS.includes(k) ? k : (grupo === 'flores' ? 'rosa' : 'helecho');
}

function formaComplemento(c) {
    return COMP_POR_CLAVE[claveModelo(c)] ?? COMP_POR_SKU[codigoSku(c.sku)] ?? 'regalo';
}
const LISTON_ESTILOS = [
    { clave: 'saten', nombre: 'Satín' },
    { clave: 'organza', nombre: 'Organza' },
    { clave: 'terciopelo', nombre: 'Terciopelo' },
    { clave: 'grosgrain', nombre: 'Grosgrain' },
    { clave: 'metalizado', nombre: 'Metalizado' },
    { clave: 'yute', nombre: 'Yute natural' },
    { clave: 'ninguno', nombre: 'Sin listón' },
];
const LISTON_COLORES = [
    { hex: 'auto', nombre: 'Combinar con las flores' },
    { hex: '#B3122E', nombre: 'Rojo pasión' },
    { hex: '#6E1423', nombre: 'Vino' },
    { hex: '#C4455A', nombre: 'Rosa antiguo' },
    { hex: '#E8B4BC', nombre: 'Rosa palo' },
    { hex: '#C2185B', nombre: 'Fucsia' },
    { hex: '#F7F4EE', nombre: 'Blanco' },
    { hex: '#EADBC2', nombre: 'Champán' },
    { hex: '#C9A245', nombre: 'Dorado' },
    { hex: '#BFC3C7', nombre: 'Plateado' },
    { hex: '#0F3D91', nombre: 'Azul zafiro' },
    { hex: '#9CC3E4', nombre: 'Celeste' },
    { hex: '#B89AD4', nombre: 'Lila' },
    { hex: '#8FA58A', nombre: 'Verde salvia' },
    { hex: '#1E1E1E', nombre: 'Negro' },
];
const CHONGOS = [
    { clave: 'clasico', nombre: 'Clásico' },
    { clave: 'doble', nombre: 'Doble' },
    { clave: 'pompon', nombre: 'Pompón' },
    { clave: 'ninguno', nombre: 'Sin chongo' },
];
const YUTE_HEX = '#C8A97E';
const catalogo = { bases: [], flores: [], follajes: [], complementos: [], plantillas: [], sugeridos: [], tiendas: [] };
const INS = {};                                         // id → insumo
const estado = {
    base: null,
    stems: [],                                          // [{ uid, id }] un elemento por tallo
    comps: {},                                          // id → cantidad
    liston: { estilo: 'saten', color: 'auto', chongo: 'clasico' },
    tarjeta: { activa: true, plantilla: null, para: '', mensaje: '', firma: '' },
};
const bus = new EventTarget();
let uid = 1;

function preparar(datos) {
    for (const k of Object.keys(catalogo)) catalogo[k] = datos[k] ?? [];

    for (const b of catalogo.bases) {
        b.forma = formaBase(b);
        INS[b.id] = b;
    }
    for (const grupo of ['flores', 'follajes']) {
        for (const i of catalogo[grupo]) {
            const m = i.modelo;
            const glb = m && m.activo !== false && m.tipo_geometria === 'glb' && m.archivo ? m.archivo : null;
            i.def = {
                id: i.id,
                kind: formaTallo(i, grupo),
                color: colorSeguro(i.color_hex, COLOR_POR_DEFECTO[grupo]),
                escala: Number(m?.escala) > 0 ? Number(m.escala) : 1,
                follaje: grupo === 'follajes',
                glb,
            };
            INS[i.id] = i;
        }
    }
    for (const c of catalogo.complementos) {
        c.extra = formaComplemento(c);
        c.colorHex = colorSeguro(c.color_hex, null);
        INS[c.id] = c;
    }

    const jarron = catalogo.bases.find((b) => b.forma === 'jarron');
    estado.base = (jarron ?? catalogo.bases[0])?.id ?? null;
    estado.tarjeta.plantilla = catalogo.plantillas.find((p) => !p.ocasion)?.id ?? catalogo.plantillas[0]?.id ?? null;
    if (!catalogo.plantillas.length) estado.tarjeta.activa = false;
}

const cuenta = () => estado.stems.reduce((m, s) => ((m[s.id] = (m[s.id] || 0) + 1), m), {});
const plantillaActual = () => catalogo.plantillas.find((p) => p.id === estado.tarjeta.plantilla) ?? null;

function colorAutomatico() {
    const c = cuenta();
    let mejor = null, max = 0;
    for (const f of catalogo.flores) if ((c[f.id] ?? 0) > max) { max = c[f.id]; mejor = f; }
    return mejor ? mejor.def.color : '#C4455A';
}
function listonActual() {
    const l = estado.liston;
    const lazo = catalogo.complementos.find((c) => c.extra === 'lazo' && estado.comps[c.id]);
    let hex = l.estilo === 'yute' ? YUTE_HEX : (l.color === 'auto' ? colorAutomatico() : l.color);
    if (lazo?.colorHex) hex = lazo.colorHex;   // el complemento "lazo" de la BD manda en el color del chongo
    return { estilo: l.estilo, chongo: lazo ? (l.chongo === 'ninguno' ? 'clasico' : l.chongo) : l.chongo, hex, grande: !!lazo };
}
const BASE_ICONO = {
    jarron: { relleno: '#d3ece8', trazo: '#5f9c95', d: 'M-.36 0H.36V-1.5L.4-1.6H-.4L-.36-1.5Z' },
    canasta: { relleno: '#cda56c', trazo: '#7d5a2c', d: 'M-.62 0H.62L.82-.8H-.82Z', extra: '<path d="M-.74 -.8C-.74 -1.75 .74 -1.75 .74 -.8" fill="none" stroke="#7d5a2c" stroke-width=".07"/>' },
    caja: { relleno: '#F8CDD4', trazo: '#C4455A', d: 'M-.7 0H.7V-.95H-.7Z', extra: '<path d="M-.74 -.72H.74V-.95H-.74Z" fill="#C4455A" opacity=".55"/>' },
    centro: { relleno: '#f1ebdf', trazo: '#9b8b70', d: 'M-.32 0H.32L.14-.2L.2-.3C.7-.36 .95-.5 .98-.66H-.98C-.95-.5 -.7-.36 -.2-.3L-.14-.2Z' },
    ramo: { relleno: '#e3c79d', trazo: '#9c7a4a', d: 'M-.06 0H.06L.75-1.55L.2-1.3L0-1.6L-.2-1.3L-.75-1.55Z' },
};

function iconoBase(forma) {
    const v = BASE_ICONO[forma] ?? BASE_ICONO.jarron;
    return `<svg viewBox="-1 -1.72 2 1.8" aria-hidden="true"><path d="${v.d}" fill="${v.relleno}" stroke="${v.trazo}" stroke-width=".045" stroke-linejoin="round"/>${v.extra ?? ''}</svg>`;
}

function iconoFlor(kind, color) {
    const anillo = (n, d, relleno, extra = '', giro = 0) => Array.from({ length: n }, (_, i) =>
        `<path d="${d}" fill="${relleno}" ${extra} transform="rotate(${giro + (i * 360) / n})"/>`).join('');
    const redondo = 'M0 0C-5 -3 -5.2 -10 0 -11C5.2 -10 5 -3 0 0Z';
    const punta = 'M0 0C-3.2 -4 -2.6 -9 0 -12C2.6 -9 3.2 -4 0 0Z';
    const cinta = 'M0 -2C-1.7 -4 -1.7 -10 0 -11C1.7 -10 1.7 -4 0 -2Z';
    const abanico = 'M0 0L-4 -9L-2.6 -10.4L-1.3 -9.4L0 -10.8L1.3 -9.4L2.6 -10.4L4 -9Z';
    const borde = 'stroke="rgba(0,0,0,.2)" stroke-width=".7"';
    const tallo = (c = '#4b7a36') => `<path d="M0 11V2" stroke="${c}" stroke-width="1.6"/>`;
    let d = '';

    switch (kind) {
        case 'rosa':
            d = anillo(5, redondo, color, borde) + `<circle r="5.2" fill="${color}" ${borde}/>`
              + '<path d="M-2.4 .6c-.2-2.4 2.8-3.2 3.8-1.2.8 1.8-.8 3.4-2.6 2.9" fill="none" stroke="rgba(0,0,0,.35)" stroke-width="1" stroke-linecap="round"/>';
            break;
        case 'clavel':
            d = anillo(10, abanico, color, borde) + anillo(6, abanico, color, borde + ' opacity=".9"', 30).replace(/rotate\(/g, 'scale(.6) rotate(');
            break;
        case 'girasol':
            d = anillo(12, punta, color, borde) + '<circle r="4.6" fill="#4a2b12"/><circle r="2.6" fill="#6b4a1b"/>';
            break;
        case 'lirio':
            d = anillo(6, punta, color, borde, 30) + '<circle r="1.6" fill="#cfe08a"/>'
              + [0, 60, 120, 180, 240, 300].map((a) => `<circle cx="0" cy="-4.5" r=".9" fill="#9a4a1c" transform="rotate(${a + 15})"/>`).join('');
            break;
        case 'orquidea':
            d = `<path d="M0 0C-2 -4 -2 -10 0 -11C2 -10 2 -4 0 0Z" fill="${color}" ${borde}/>`
              + `<path d="M0 0C-4 -2 -10 -4 -10 0C-10 4 -4 3 0 0Z" fill="${color}" ${borde}/>`
              + `<path d="M0 0C4 -2 10 -4 10 0C10 4 4 3 0 0Z" fill="${color}" ${borde}/>`
              + `<path d="M0 0C-2 3 -3 9 0 10C3 9 2 3 0 0Z" fill="${color}" ${borde}/>`
              + '<path d="M-2 1C-2 5 2 5 2 1Z" fill="#f2c94c"/>';
            break;
        case 'astromelia':
            d = [[-5, -3], [5, -4], [0, 4]].map(([x, y]) => `<g transform="translate(${x} ${y}) scale(.48)">${anillo(6, punta, color, borde, 30)}<circle r="2" fill="#f2c94c"/></g>`).join('');
            break;
        case 'tulipan':
            d = tallo() + `<path d="M-6.5 -7C-7 0 -4 3.5 0 3.5S7 0 6.5 -7L3.2 -3.6 0 -9 -3.2 -3.6Z" fill="${color}" ${borde}/>`;
            break;
        case 'margarita':
            d = anillo(14, cinta, color, borde) + '<circle r="3.4" fill="#e8b21f"/>';
            break;
        case 'gerbera':
            d = anillo(16, cinta, color, borde) + anillo(12, cinta, color, borde + ' opacity=".85"', 15).replace(/rotate\(/g, 'scale(.7) rotate(')
              + '<circle r="3" fill="#2f2a12"/><circle r="3" fill="none" stroke="#e7c34a" stroke-width=".8"/>';
            break;
        case 'crisantemo':
            d = [10, 7.5, 5, 2.5].map((r, k) => Array.from({ length: 6 + k * 3 }, (_, i) => {
                const a = (i / (6 + k * 3)) * Math.PI * 2 + k;
                return `<circle cx="${(Math.cos(a) * (10 - r) * .7).toFixed(2)}" cy="${(Math.sin(a) * (10 - r) * .7).toFixed(2)}" r="${(r * .32 + 1.4).toFixed(2)}" fill="${color}" ${borde}/>`;
            }).join('')).join('');
            break;
        case 'hortensia':
            d = [[0, 0], [-4, -3], [4, -3], [-5, 3], [5, 3], [0, -6], [0, 6], [-7, 0], [7, 0]]
                .map(([x, y]) => `<circle cx="${x}" cy="${y}" r="3.4" fill="${color}" ${borde}/>`).join('');
            break;
        case 'paniculata':
            d = '<path d="M0 11V3M0 4L-5 -3M0 4L5 -3M0 3L0 -5" stroke="#7c9a5b" stroke-width=".9" fill="none"/>'
              + [[-5, -4], [5, -4], [0, -6], [-7, -1], [7, -1], [-2.5, -8.5], [2.5, -8.5], [-3, -3], [3, -3], [0, -2]]
                .map(([x, y]) => `<circle cx="${x}" cy="${y}" r="2.1" fill="${color}" stroke="rgba(0,0,0,.3)" stroke-width=".5"/>`).join('');
            break;
        case 'eucalipto':
            d = '<path d="M-1 11C1 4 -1 -3 2 -11" fill="none" stroke="#6e5f58" stroke-width="1.2"/>'
              + [[-4.6, 6, 4.2], [3.6, -1, 3.8], [-2, -7.5, 3.2]]
                .map(([x, y, r]) => `<circle cx="${x}" cy="${y}" r="${r}" fill="${color}" ${borde}/>`).join('');
            break;
        case 'helecho':
            d = `<path d="M0 11V-11" stroke="${color}" stroke-width="1.2"/>`
              + [-8, -4, 0, 4, 8].map((y, k) => `<path d="M0 ${y}L${-7 + k * .6} ${y - 3}M0 ${y}L${7 - k * .6} ${y - 3}" stroke="${color}" stroke-width="2.2" stroke-linecap="round"/>`).join('');
            break;
        case 'ruscus':
            d = `<path d="M-1 11C0 3 1 -4 0 -11" fill="none" stroke="${color}" stroke-width="1"/>`
              + [[-1, 6, -40], [1, 1, 40], [-1, -4, -35], [1, -8, 35]]
                .map(([x, y, a]) => `<ellipse cx="${x}" cy="${y}" rx="1.8" ry="4" fill="${color}" ${borde} transform="rotate(${a} ${x} ${y}) translate(${a > 0 ? 2.5 : -2.5} 0)"/>`).join('');
            break;
        case 'monstera':
            d = `<path d="M0 11V4" stroke="${color}" stroke-width="1.4"/><path d="M0 4C-10 2 -10 -10 0 -11C10 -10 10 2 0 4Z" fill="${color}" ${borde}/>`
              + '<path d="M0 4V-10M-9 -3L-4 -3M9 -3L4 -3M-8 -7L-4 -6M8 -7L4 -6M-7 1L-3 0M7 1L3 0" stroke="#fff" stroke-width="1.2" stroke-linecap="round"/>';
            break;
        case 'pittosporum':
            d = '<path d="M0 11V0" stroke="#5b4a38" stroke-width="1.2"/>'
              + anillo(7, 'M0 0C-2.6 -3 -2.6 -8 0 -9.5C2.6 -8 2.6 -3 0 0Z', color, borde);
            break;
        case 'esparraguera':
            d = `<path d="M0 11V-11" stroke="${color}" stroke-width=".9"/>`
              + [-9, -6, -3, 0, 3, 6].map((y, k) => {
                  const w = 3 + k;
                  return `<path d="M0 ${y}L${-w} ${y + 1.5}M0 ${y}L${w} ${y + 1.5}M${-w * .5} ${y + .7}L${-w * .5} ${y - 1.3}M${w * .5} ${y + .7}L${w * .5} ${y - 1.3}" stroke="${color}" stroke-width=".7"/>`;
              }).join('');
            break;
        case 'olivo':
            d = '<path d="M-2 11C0 3 0 -4 2 -11" fill="none" stroke="#6e6a52" stroke-width="1"/>'
              + [[-1.5, 7, -50], [.5, 3, 45], [-.5, -1, -45], [1.2, -5, 40], [1.6, -9, -30]]
                .map(([x, y, a]) => `<ellipse cx="${x}" cy="${y}" rx="1.2" ry="4.4" fill="${color}" ${borde} transform="rotate(${a} ${x} ${y}) translate(0 -3)"/>`).join('');
            break;
    }
    return `<svg viewBox="-12 -12 24 24" aria-hidden="true">${d}</svg>`;
}

function iconoComplemento(tipo, color) {
    const c = color ?? '#C4455A';
    const borde = 'stroke="rgba(0,0,0,.22)" stroke-width=".7"';
    const formas = {
        chocolates: `<path d="M0 9C-9 3 -10 -3 -7 -6C-4.5 -8.5 -1.5 -7.5 0 -5C1.5 -7.5 4.5 -8.5 7 -6C10 -3 9 3 0 9Z" fill="#b5173d" ${borde}/><path d="M-6 -2L6 4M6 -2L-6 4" stroke="#d8b04a" stroke-width="1.1"/>`,
        osito: `<circle cx="-6" cy="-6" r="3.2" fill="#a8774b"/><circle cx="6" cy="-6" r="3.2" fill="#a8774b"/><circle r="8" fill="#a8774b" ${borde}/><ellipse cy="3" rx="4" ry="3" fill="#e3c49c"/><circle cx="-3" cy="-1.5" r="1" fill="#1d1512"/><circle cx="3" cy="-1.5" r="1" fill="#1d1512"/><ellipse cy="2" rx="1.4" ry="1" fill="#1d1512"/>`,
        globo: `<path d="M0 6C-8 0 -9 -6 -6 -9C-3.5 -11.5 -1 -10 0 -8C1 -10 3.5 -11.5 6 -9C9 -6 8 0 0 6Z" fill="${color ?? '#e0244e'}" ${borde}/><path d="M0 6C1 8 -1 9 0 11.5" stroke="#9b9b9b" fill="none" stroke-width=".8"/>`,
        vino: `<path d="M-3 11H3V-1C3 -3 1.6 -4 1.4 -5V-11H-1.4V-5C-1.6 -4 -3 -3 -3 -1Z" fill="#1f3b22" ${borde}/><rect x="-3" y="1" width="6" height="5" fill="#f3ead8"/><rect x="-1.5" y="-11" width="3" height="3" fill="#7a1022"/>`,
        regalo: `<rect x="-8" y="-3" width="16" height="13" rx="1" fill="${c}" ${borde}/><rect x="-9" y="-6" width="18" height="4" rx="1" fill="${c}" ${borde}/><path d="M0 -6V10" stroke="#fff" stroke-width="2"/><path d="M0 -6C-6 -12 -8 -6 0 -6C8 -6 6 -12 0 -6Z" fill="none" stroke="#fff" stroke-width="1.4"/>`,
        lazo: `<path d="M0 0C-5 -6 -11 -5 -10 0C-11 5 -5 6 0 0C5 6 11 5 10 0C11 -5 5 -6 0 0Z" fill="${c}" ${borde}/><path d="M-1 1L-4 10M1 1L4 10" stroke="${c}" stroke-width="2.2"/><circle r="2" fill="${c}" ${borde}/>`,
        mariposa: `<path d="M0 0C-4 -9 -11 -8 -9 -2C-8 1 -4 1 0 0C-4 2 -9 6 -6 9C-3 10 -1 5 0 0C1 5 3 10 6 9C9 6 4 2 0 0C4 1 8 1 9 -2C11 -8 4 -9 0 0Z" fill="${c}" ${borde}/><path d="M0 -4V5" stroke="#2c2420" stroke-width="1.2"/>`,
        perlas: `<path d="M-7 10C-4 2 -3 -4 -6 -8M0 10V-6M7 10C4 2 3 -4 6 -8" stroke="#b8a98c" fill="none" stroke-width=".7"/><circle cx="-6" cy="-8" r="2.8" fill="#f6f0e6" ${borde}/><circle cy="-6" r="3.2" fill="#f6f0e6" ${borde}/><circle cx="6" cy="-8" r="2.8" fill="#f6f0e6" ${borde}/>`,
    };
    return `<svg viewBox="-12 -12 24 24" aria-hidden="true">${formas[tipo] ?? formas.regalo}</svg>`;
}

function iconoChongo(tipo) {
    const t = 'fill="currentColor" stroke="none"';
    const formas = {
        clasico: `<path d="M0 0C-4 -6 -11 -5 -10 0C-11 5 -4 6 0 0C4 6 11 5 10 0C11 -5 4 -6 0 0Z" ${t}/><path d="M-1 1L-5 10M1 1L5 10" stroke="currentColor" stroke-width="2.2"/>`,
        doble: `<path d="M0 0C-4 -8 -12 -8 -11 -2C-12 3 -4 3 0 0C4 3 12 3 11 -2C12 -8 4 -8 0 0Z" ${t} opacity=".55"/><path d="M0 0C-3 -4 -8 -3 -8 1C-8 5 -3 4 0 0C3 4 8 5 8 1C8 -3 3 -4 0 0Z" ${t}/><path d="M-1 1L-5 10M1 1L5 10" stroke="currentColor" stroke-width="2.2"/>`,
        pompon: Array.from({ length: 10 }, (_, i) => `<ellipse cx="0" cy="-5.5" rx="2.6" ry="5" ${t} opacity="${i % 2 ? .6 : 1}" transform="rotate(${i * 36})"/>`).join(''),
        ninguno: '<path d="M-10 0H10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><path d="M-7 -7L7 7" stroke="currentColor" stroke-width="1.4" opacity=".5"/>',
    };
    return `<svg viewBox="-12 -12 24 24" aria-hidden="true">${formas[tipo]}</svg>`;
}
const contador = (i, tipo = '', max = '') => `
    <span class="cr-contador">
        <button type="button" data-accion="menos" data-id="${i.id}" ${tipo} aria-label="Quitar ${escaparHtml(i.nombre)}">−</button>
        <input type="number" class="cr-cantidad" min="0" ${max ? `max="${max}"` : ''} step="1" inputmode="numeric" value="0"
               data-id="${i.id}" ${tipo} aria-label="Cantidad de ${escaparHtml(i.nombre)}">
        <button type="button" data-accion="mas" data-id="${i.id}" ${tipo} aria-label="Agregar ${escaparHtml(i.nombre)}">+</button>
    </span>`;

const filaTallo = (i) => `
    <li class="cr-item" id="crFila${i.id}">
        <span class="cr-icono">${iconoFlor(i.def.kind, i.def.color)}</span>
        <span><b>${escaparHtml(i.nombre)}</b><small>${fmt(i.precio)} c/u${i.color_nombre ? ` · ${escaparHtml(i.color_nombre)}` : ''}</small></span>
        ${contador(i)}
    </li>`;

const filaComplemento = (i) => `
    <li class="cr-item" id="crFila${i.id}">
        <span class="cr-icono">${iconoComplemento(i.extra, i.colorHex)}</span>
        <span><b>${escaparHtml(i.nombre)}</b><small>${fmt(i.precio)}${i.max_por_diseno ? ` · máx. ${i.max_por_diseno}` : ''}</small></span>
        ${contador(i, 'data-tipo="comp"', i.max_por_diseno ?? '')}
    </li>`;

const vacio = (texto) => `<li class="small">${texto}</li>`;

function textoBase(b) {
    const d = b.detalle_base;
    const partes = [fmt(b.precio)];
    if (d?.material) partes.push(escaparHtml(d.material));
    return partes.map((p) => `<small>${p}</small>`).join('');
}

function pintarListas() {
    $('#crBases').innerHTML = catalogo.bases.map((b) => `
        <label class="cr-opcion" for="crBase${b.id}">
            <input type="radio" name="crBase" id="crBase${b.id}" value="${b.id}"${b.id === estado.base ? ' checked' : ''}>
            ${iconoBase(b.forma)}
            <span><b>${escaparHtml(b.nombre)}</b>${textoBase(b)}</span>
        </label>`).join('');

    $('#crFlores').innerHTML = catalogo.flores.map(filaTallo).join('') || vacio('No hay flores disponibles.');
    $('#crFollajes').innerHTML = catalogo.follajes.map(filaTallo).join('') || vacio('No hay follajes disponibles.');
    $('#crComplementos').innerHTML = catalogo.complementos.map(filaComplemento).join('') || vacio('No hay complementos disponibles.');

    $('#crListonEstilos').innerHTML = LISTON_ESTILOS.map((e) => `
        <label class="cr-chip-op">
            <input type="radio" name="crListonEstilo" value="${e.clave}"${e.clave === estado.liston.estilo ? ' checked' : ''}>
            <span>${e.nombre}</span>
        </label>`).join('');

    $('#crListonColores').innerHTML = LISTON_COLORES.map((c) => `
        <label class="cr-color${c.hex === 'auto' ? ' cr-color-auto' : ''}" title="${c.nombre}"${c.hex === 'auto' ? '' : ` style="--c:${c.hex}"`}>
            <input type="radio" name="crListonColor" value="${c.hex}" aria-label="${c.nombre}"${c.hex === estado.liston.color ? ' checked' : ''}>
            <span aria-hidden="true">${c.hex === 'auto' ? '<i class="bi bi-magic"></i>' : ''}</span>
        </label>`).join('');

    $('#crChongos').innerHTML = CHONGOS.map((c) => `
        <label class="cr-chip-op">
            <input type="radio" name="crChongo" value="${c.clave}"${c.clave === estado.liston.chongo ? ' checked' : ''}>
            <span>${iconoChongo(c.clave)}${c.nombre}</span>
        </label>`).join('');
}

let avisoT;
function aviso(texto) {
    const t = $('#crAviso');
    t.textContent = texto;
    t.classList.add('cr-ver');
    clearTimeout(avisoT);
    avisoT = setTimeout(() => t.classList.remove('cr-ver'), 2800);
}

function emitir() {
    render();
    bus.dispatchEvent(new Event('cambio'));
}
function agregar(id, n = 1) {
    for (let k = 0; k < n; k++) estado.stems.push({ uid: uid++, id });
    emitir();
}

function quitar(id, n = 1) {
    for (let i = estado.stems.length - 1; i >= 0 && n > 0; i--) {
        if (estado.stems[i].id === id) { estado.stems.splice(i, 1); n--; }
    }
    emitir();
}

function fijarTallos(id, cantidad) {
    const actual = cuenta()[id] ?? 0;
    if (cantidad - actual > 150) aviso('Es un arreglo muy grande: la vista 3D puede tardar un poco en acomodarlo.');
    if (cantidad > actual) agregar(id, cantidad - actual);
    else if (cantidad < actual) quitar(id, actual - cantidad);
    else render();
}

function fijarComplemento(id, cantidad) {
    const ins = INS[id], max = ins.max_por_diseno ?? Infinity;
    if (cantidad > max) { aviso(`Máximo ${max} de ${ins.nombre} por diseño.`); cantidad = max; }
    if (cantidad <= 0) delete estado.comps[id]; else estado.comps[id] = cantidad;
    emitir();
}
let armado = null, idxSugerido = 0;
const parar = () => { clearInterval(armado); armado = null; };

function marcarBase(id) {
    estado.base = id;
    const r = document.getElementById(`crBase${id}`);
    if (r) r.checked = true;
}

function sugerido() {
    parar();
    let grupos = [], titulo = '';
    const comps = {};
    const validos = catalogo.sugeridos.filter((s) => s.items.some((it) => INS[it.id]));

    if (validos.length) {
        const s = validos[idxSugerido++ % validos.length];
        if (s.base_id && INS[s.base_id]) marcarBase(s.base_id);
        for (const it of s.items) {
            if (!INS[it.id]) continue;
            if (it.paso === 4) comps[it.id] = Math.min(it.cantidad, INS[it.id].max_por_diseno ?? it.cantidad);
            else grupos.push(Array(it.cantidad).fill(it.id));
        }
        titulo = `Inspirado en «${s.nombre}${s.tamano ? ` · ${s.tamano}` : ''}»`;
    } else {
        grupos = [...catalogo.flores.slice(0, 3).map((f) => Array(4).fill(f.id)), ...catalogo.follajes.slice(0, 1).map((f) => Array(3).fill(f.id))];
        titulo = 'Diseño sugerido con el catálogo disponible';
    }
    if (!grupos.length) return;
    const receta = [];
    for (let k = 0; grupos.some((g) => g.length); k++) {
        const g = grupos[k % grupos.length];
        if (g.length) receta.push(g.pop());
    }

    estado.stems = [];
    estado.comps = comps;
    emitir();
    aviso(titulo);

    if (REDUCIDO) {
        for (const id of receta) estado.stems.push({ uid: uid++, id });
        emitir();
        return;
    }
    let k = 0;
    armado = setInterval(() => {
        if (k >= receta.length) return parar();
        estado.stems.push({ uid: uid++, id: receta[k++] });
        emitir();
    }, 90);
}

const TARJETA_W = 1200, TARJETA_H = 840;
const FUENTES_SISTEMA = ['georgia', 'times new roman', 'times', 'arial', 'helvetica', 'verdana', 'tahoma', 'trebuchet ms', 'garamond', 'serif', 'sans-serif', 'cursive'];
const fuentesCargadas = new Map();
const limpiarFuente = (f) => String(f || 'Georgia').replace(/["';{}<>\\]/g, '').trim() || 'Georgia';
const pilaFuente = (f) => `"${limpiarFuente(f)}", Georgia, "Times New Roman", serif`;

function cargarFuente(fuente) {
    const f = limpiarFuente(fuente);
    if (fuentesCargadas.has(f)) return fuentesCargadas.get(f);
    let p;
    if (FUENTES_SISTEMA.includes(f.toLowerCase())) {
        p = Promise.resolve();
    } else {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = `https://fonts.googleapis.com/css2?family=${encodeURIComponent(f).replace(/%20/g, '+')}&display=swap`;
        p = new Promise((res) => { link.onload = res; link.onerror = res; document.head.append(link); })
            .then(() => Promise.race([document.fonts.load(`48px "${f}"`), new Promise((r) => setTimeout(r, 4000))]))
            .catch(() => {});
    }
    fuentesCargadas.set(f, p);
    return p;
}

const imagenesFondo = new Map();
function cargarImagen(url) {
    if (!url) return Promise.resolve(null);
    if (!imagenesFondo.has(url)) {
        imagenesFondo.set(url, new Promise((res) => {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => res(img);
            img.onerror = () => res(null);
            img.src = url;
        }));
    }
    return imagenesFondo.get(url);
}

function hashTexto(s) {
    let h = 2166136261;
    for (const ch of String(s)) { h ^= ch.codePointAt(0); h = Math.imul(h, 16777619); }
    return h >>> 0;
}
function azar(seed) {
    let s = (seed >>> 0) || 1;
    return () => { s = (s + 0x6D2B79F5) | 0; let t = Math.imul(s ^ (s >>> 15), 1 | s); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; };
}
function hexRgb(hex) { const n = parseInt(hex.slice(1), 16); return [(n >> 16) & 255, (n >> 8) & 255, n & 255]; }
function mezclar(a, b, t) {
    const x = hexRgb(a), y = hexRgb(b);
    return `rgb(${x.map((v, i) => Math.round(v + (y[i] - v) * t)).join(',')})`;
}
const rgba = (hex, a) => `rgba(${hexRgb(hex).join(',')},${a})`;

function ramita(ctx, x, y, ang, largo, color, R, s) {
    ctx.save();
    ctx.translate(x, y); ctx.rotate(ang);
    ctx.strokeStyle = color; ctx.lineWidth = 2.2 * s; ctx.lineCap = 'round';
    ctx.beginPath(); ctx.moveTo(0, 0); ctx.quadraticCurveTo(largo * .5, -largo * .12, largo, 0); ctx.stroke();
    const n = 7;
    for (let i = 1; i <= n; i++) {
        const t = i / (n + 1), px = largo * t, py = -largo * .12 * 4 * t * (1 - t) * .5;
        for (const lado of [-1, 1]) {
            if (i === n && lado === 1) continue;
            const tam = (1 - t * .55) * 26 * s;
            ctx.save();
            ctx.translate(px, py); ctx.rotate(lado * (.75 + R() * .2) - .1);
            ctx.fillStyle = rgba(color, .55 + R() * .35);
            ctx.beginPath(); ctx.ellipse(0, -tam * .9 * lado, tam * .38, tam, 0, 0, Math.PI * 2); ctx.fill();
            ctx.restore();
        }
    }
    ctx.fillStyle = color;
    for (let i = 0; i < 4; i++) { ctx.beginPath(); ctx.arc(largo * (.25 + R() * .7), (R() - .5) * 40 * s, (3 + R() * 3) * s, 0, Math.PI * 2); ctx.fill(); }
    ctx.restore();
}

function florecita(ctx, x, y, r, color, centro) {
    ctx.save(); ctx.translate(x, y);
    for (let i = 0; i < 5; i++) {
        ctx.rotate((Math.PI * 2) / 5);
        ctx.fillStyle = color; ctx.beginPath(); ctx.ellipse(0, -r * .62, r * .42, r * .62, 0, 0, Math.PI * 2); ctx.fill();
    }
    ctx.fillStyle = centro; ctx.beginPath(); ctx.arc(0, 0, r * .28, 0, Math.PI * 2); ctx.fill();
    ctx.restore();
}

function dibujarFondoTarjeta(ctx, W, H, plantilla, imagen) {
    const tinta = colorSeguro(plantilla?.color_texto, '#333333');
    const R = azar(hashTexto(`${plantilla?.id ?? 0}|${plantilla?.nombre ?? ''}`));
    const s = W / TARJETA_W;
    ctx.save();
    ctx.clearRect(0, 0, W, H);
    ctx.fillStyle = mezclar('#FFFDF8', tinta, .035);
    ctx.fillRect(0, 0, W, H);

    for (let i = 0; i < 900 * s * s + 120; i++) {
        ctx.strokeStyle = `rgba(${R() < .5 ? '120,100,80' : '255,255,255'},${.04 + R() * .05})`;
        ctx.lineWidth = .8 * s + .3;
        const x = R() * W, y = R() * H, a = R() * Math.PI, l = (4 + R() * 12) * s;
        ctx.beginPath(); ctx.moveTo(x, y); ctx.lineTo(x + Math.cos(a) * l, y + Math.sin(a) * l); ctx.stroke();
    }

    if (imagen) {
        const k = Math.max(W / imagen.width, H / imagen.height);
        ctx.drawImage(imagen, (W - imagen.width * k) / 2, (H - imagen.height * k) / 2, imagen.width * k, imagen.height * k);
        ctx.fillStyle = 'rgba(255,253,248,.72)';
        ctx.beginPath(); ctx.roundRect(W * .08, H * .1, W * .84, H * .8, 24 * s); ctx.fill();
        ctx.restore();
        return;
    }

    const suave = mezclar(tinta, '#FFFDF8', .55), muySuave = mezclar(tinta, '#FFFDF8', .82);
    const variante = hashTexto(`${plantilla?.id ?? 0}${plantilla?.nombre ?? ''}`) % 5;
    ctx.lineWidth = 2 * s;
    switch (variante) {
        case 0: 
            ctx.strokeStyle = rgba(tinta, .35);
            ctx.strokeRect(34 * s, 34 * s, W - 68 * s, H - 68 * s);
            ramita(ctx, 40 * s, 120 * s, -.55, 300 * s, tinta, R, s);
            ramita(ctx, W - 40 * s, H - 120 * s, Math.PI - .55, 300 * s, tinta, R, s);
            break;
        case 1: {
            for (const [cx, cy] of [[W * .92, H * .08], [W * .06, H * .94]]) {
                for (let i = 0; i < 14; i++) {
                    const x = cx + (R() - .5) * 320 * s, y = cy + (R() - .5) * 240 * s, r = (60 + R() * 120) * s;
                    const g = ctx.createRadialGradient(x, y, 0, x, y, r);
                    g.addColorStop(0, rgba(tinta, .13 + R() * .08)); g.addColorStop(1, rgba(tinta, 0));
                    ctx.fillStyle = g; ctx.beginPath(); ctx.arc(x, y, r, 0, Math.PI * 2); ctx.fill();
                }
                for (let i = 0; i < 4; i++) florecita(ctx, cx + (R() - .5) * 220 * s, cy + (R() - .5) * 160 * s, (20 + R() * 16) * s, suave, tinta);
            }
            break;
        }
        case 2:
            ctx.strokeStyle = rgba(tinta, .55);
            ctx.strokeRect(30 * s, 30 * s, W - 60 * s, H - 60 * s);
            ctx.lineWidth = 1 * s;
            ctx.strokeRect(44 * s, 44 * s, W - 88 * s, H - 88 * s);
            for (const [x, y] of [[44, 44], [W / s - 44, 44], [44, H / s - 44], [W / s - 44, H / s - 44]]) {
                ctx.save(); ctx.translate(x * s, y * s); ctx.rotate(Math.PI / 4);
                ctx.fillStyle = tinta; ctx.fillRect(-9 * s, -9 * s, 18 * s, 18 * s);
                ctx.fillStyle = '#FFFDF8'; ctx.fillRect(-4 * s, -4 * s, 8 * s, 8 * s);
                ctx.restore();
            }
            ctx.strokeStyle = rgba(tinta, .5); ctx.lineWidth = 2 * s;
            ctx.beginPath(); ctx.moveTo(W * .38, H * .9); ctx.quadraticCurveTo(W * .5, H * .86, W * .62, H * .9); ctx.stroke();
            break;
        case 3: { 
            ctx.strokeStyle = rgba(tinta, .45); ctx.lineWidth = 2.5 * s;
            ctx.beginPath(); ctx.moveTo(W * .08, H * .06); ctx.quadraticCurveTo(W * .5, H * .2, W * .92, H * .06); ctx.stroke();
            for (let i = 0; i <= 22; i++) {
                const t = i / 22, x = W * (.08 + .84 * t), y = H * (.06 + .28 * t * (1 - t));
                ctx.save(); ctx.translate(x, y); ctx.rotate((R() - .5) * 2.4);
                ctx.fillStyle = rgba(tinta, .45 + R() * .4);
                ctx.beginPath(); ctx.ellipse(0, 12 * s, 7 * s, 16 * s, 0, 0, Math.PI * 2); ctx.fill();
                ctx.restore();
            }
            for (const t of [.25, .5, .75]) florecita(ctx, W * (.08 + .84 * t), H * (.06 + .28 * t * (1 - t)) + 6 * s, 26 * s, suave, tinta);
            ctx.strokeStyle = rgba(tinta, .3); ctx.lineWidth = 1.5 * s;
            ctx.beginPath(); ctx.moveTo(W * .3, H * .93); ctx.lineTo(W * .7, H * .93); ctx.stroke();
            break;
        }
        default: {
            ctx.fillStyle = muySuave; ctx.fillRect(0, 0, W, H * .13);
            ctx.fillStyle = rgba(tinta, .22);
            for (let x = 18 * s; x < W; x += 36 * s) for (let y = 16 * s; y < H * .13; y += 32 * s) { ctx.beginPath(); ctx.arc(x + ((y / (32 * s)) % 2) * 18 * s, y, 4 * s, 0, Math.PI * 2); ctx.fill(); }
            ctx.fillStyle = tinta; ctx.fillRect(0, H * .13, W, 3 * s);
            ctx.fillStyle = muySuave; ctx.fillRect(0, H * .95, W, H * .05);
            break;
        }
    }
    ctx.restore();
}

function envolver(ctx, texto, maxW) {
    const lineas = [];
    for (const parrafo of String(texto).split('\n')) {
        let linea = '';
        for (let palabra of parrafo.split(/\s+/).filter(Boolean)) {
            while (ctx.measureText(palabra).width > maxW && palabra.length > 1) {
                let corte = palabra.length - 1;
                while (corte > 1 && ctx.measureText(palabra.slice(0, corte)).width > maxW) corte--;
                if (linea) { lineas.push(linea); linea = ''; }
                lineas.push(palabra.slice(0, corte));
                palabra = palabra.slice(corte);
            }
            const prueba = linea ? `${linea} ${palabra}` : palabra;
            if (ctx.measureText(prueba).width > maxW && linea) { lineas.push(linea); linea = palabra; }
            else linea = prueba;
        }
        lineas.push(linea);
    }
    return lineas;
}
function ajustar(ctx, texto, fuente, maxW, maxH, max, min) {
    let tam = max, lineas = [];
    for (; tam >= min; tam *= .94) {
        ctx.font = `${tam}px ${fuente}`;
        lineas = envolver(ctx, texto, maxW);
        if (lineas.length * tam * 1.28 <= maxH) return { tam, lineas };
    }
    tam = min;
    ctx.font = `${tam}px ${fuente}`;
    lineas = envolver(ctx, texto, maxW);
    const caben = Math.max(1, Math.floor(maxH / (tam * 1.28)));
    if (lineas.length > caben) { lineas = lineas.slice(0, caben); lineas[caben - 1] += '…'; }
    return { tam, lineas };
}

const ZONA = { para: [.5, .2], mensaje: [.12, .3, .76, .46], firma: [.5, .86] };

function dibujarTextoTarjeta(ctx, W, H, plantilla, t) {
    const fuente = pilaFuente(plantilla?.fuente);
    const tinta = colorSeguro(plantilla?.color_texto, '#333333');
    ctx.save();
    ctx.fillStyle = tinta;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';

    const linea = (texto, x, y, tam) => {
        ctx.font = `${tam}px ${fuente}`;
        let s = tam;
        while (ctx.measureText(texto).width > W * .8 && s > tam * .45) { s *= .94; ctx.font = `${s}px ${fuente}`; }
        ctx.fillText(texto, x, y);
    };
    if (t.para.trim()) linea(`Para ${t.para.trim()}`, W * ZONA.para[0], H * ZONA.para[1], H * .075);

    let tamMensaje = H * .1;
    if (t.mensaje.trim()) {
        const [zx, zy, zw, zh] = ZONA.mensaje;
        const { tam, lineas } = ajustar(ctx, t.mensaje.trim(), fuente, W * zw, H * zh, H * .1, H * .032);
        tamMensaje = tam;
        ctx.font = `${tam}px ${fuente}`;
        const alto = lineas.length * tam * 1.28;
        lineas.forEach((l, i) => ctx.fillText(l, W * (zx + zw / 2), H * (zy + zh / 2) - alto / 2 + tam * 1.28 * (i + .5)));
    }
    if (t.firma.trim()) linea(`— ${t.firma.trim()}`, W * ZONA.firma[0], H * ZONA.firma[1], H * .065);
    ctx.restore();
    return tamMensaje;
}

const tarjeta = {
    canvas: document.createElement('canvas'),  
    fondo: null,                                 
    version: 0,
    tamMensaje: TARJETA_H * .1,
};
tarjeta.canvas.width = TARJETA_W;
tarjeta.canvas.height = TARJETA_H;

let rafTarjeta = 0;
function redibujarTarjeta() {
    cancelAnimationFrame(rafTarjeta);
    rafTarjeta = requestAnimationFrame(() => {
        const ctx = tarjeta.canvas.getContext('2d');
        ctx.clearRect(0, 0, TARJETA_W, TARJETA_H);
        ctx.drawImage(tarjeta.fondo, 0, 0);
        tarjeta.tamMensaje = dibujarTextoTarjeta(ctx, TARJETA_W, TARJETA_H, plantillaActual(), estado.tarjeta);
        tarjeta.version++;
        ajustarEditor();
        bus.dispatchEvent(new Event('tarjeta'));
    });
}

let disenoPedido = 0;
async function aplicarPlantilla() {
    const p = plantillaActual(), pedido = ++disenoPedido;
    const [img] = await Promise.all([cargarImagen(p?.imagen_fondo), cargarFuente(p?.fuente)]);
    if (pedido !== disenoPedido) return;
    dibujarFondoTarjeta(tarjeta.fondo.getContext('2d'), TARJETA_W, TARJETA_H, p, img);
    const editor = $('#crTarjeta');
    editor.style.setProperty('--cr-fuente', pilaFuente(p?.fuente));
    editor.style.setProperty('--cr-tinta', colorSeguro(p?.color_texto, '#333333'));
    redibujarTarjeta();
}
function ajustarEditor() {
    const editor = $('#crTarjeta');
    const k = editor.clientWidth / TARJETA_W;
    if (!k) return;
    editor.style.setProperty('--cr-tam-mensaje', `${Math.max(10, tarjeta.tamMensaje * k)}px`);
    editor.style.setProperty('--cr-tam-linea', `${Math.max(10, TARJETA_H * .068 * k)}px`);
}

function pintarPlantillas() {
    const filtro = $('#crOcasion').value;
    const lista = catalogo.plantillas.filter((p) => filtro === '' || (filtro === '-' ? !p.ocasion : p.ocasion === filtro));
    const cont = $('#crPlantillas');
    cont.innerHTML = lista.map((p) => `
        <label class="cr-plantilla" title="${escaparHtml(p.nombre)}">
            <input type="radio" name="crPlantilla" value="${p.id}"${p.id === estado.tarjeta.plantilla ? ' checked' : ''}>
            <canvas width="240" height="168" data-plantilla="${p.id}" aria-hidden="true"></canvas>
            <span>${escaparHtml(p.nombre)}</span>
        </label>`).join('') || '<p class="small mb-0">No hay plantillas para esta ocasión.</p>';

    for (const cv of cont.querySelectorAll('canvas')) {
        const p = catalogo.plantillas.find((x) => x.id === Number(cv.dataset.plantilla));
        const dibujar = (img) => {
            const ctx = cv.getContext('2d');
            dibujarFondoTarjeta(ctx, cv.width, cv.height, p, img);
            ctx.fillStyle = colorSeguro(p.color_texto, '#333333');
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.font = `${cv.height * .2}px ${pilaFuente(p.fuente)}`;
            ctx.fillText('Con cariño', cv.width / 2, cv.height * .55);
        };
        dibujar(null);
        Promise.all([cargarImagen(p.imagen_fondo), cargarFuente(p.fuente)]).then(([img]) => dibujar(img));
    }
}

function iniciarTarjeta() {
    tarjeta.fondo = $('#crTarjetaFondo');
    tarjeta.fondo.width = TARJETA_W;
    tarjeta.fondo.height = TARJETA_H;

    if (!catalogo.plantillas.length) {
        $('#crTarjetaActiva').checked = false;
        $('#crTarjetaActiva').disabled = true;
        $('#crTarjetaCuerpo').hidden = true;
        $('#crTarjetaNota').textContent = 'No hay plantillas de tarjeta activas.';
        return;
    }

    const ocasiones = [...new Set(catalogo.plantillas.map((p) => p.ocasion).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'es'));
    $('#crOcasion').innerHTML = '<option value="">Todas las ocasiones</option>'
        + (catalogo.plantillas.some((p) => !p.ocasion) ? '<option value="-">Cualquier ocasión</option>' : '')
        + ocasiones.map((o) => `<option value="${escaparHtml(o)}">${escaparHtml(o)}</option>`).join('');

    pintarPlantillas();
    aplicarPlantilla();

    $('#crOcasion').addEventListener('change', pintarPlantillas);
    $('#crPlantillas').addEventListener('change', (e) => {
        estado.tarjeta.plantilla = Number(e.target.value);
        aplicarPlantilla();
        render();
    });
    $('#crTarjetaActiva').addEventListener('change', (e) => {
        estado.tarjeta.activa = e.target.checked;
        $('#crTarjetaCuerpo').hidden = !e.target.checked;
        emitir();
    });
    for (const [sel, campo] of [['#crPara', 'para'], ['#crMensaje', 'mensaje'], ['#crFirma', 'firma']]) {
        $(sel).addEventListener('input', (e) => {
            estado.tarjeta[campo] = e.target.value;
            if (campo === 'mensaje') $('#crMensajeCuenta').textContent = `${e.target.value.length} / ${e.target.maxLength}`;
            redibujarTarjeta();
        });
    }
    $('#crVerTarjeta').addEventListener('click', () => window.Floral3D?.verTarjeta());
    new ResizeObserver(ajustarEditor).observe($('#crTarjeta'));
}

function enfocarTarjeta() {
    if (!estado.tarjeta.activa) return;
    $('#crSeccionTarjeta').scrollIntoView({ behavior: REDUCIDO ? 'auto' : 'smooth', block: 'center' });
    $('#crMensaje').focus({ preventScroll: true });
}
function descripcionListon() {
    const l = estado.liston;
    if (l.estilo === 'ninguno') return 'Sin listón';
    const estilo = (LISTON_ESTILOS.find((e) => e.clave === l.estilo)?.nombre ?? '').toLowerCase();
    const color = l.estilo === 'yute' ? ''
        : l.color === 'auto' ? ' a juego con las flores'
        : ` ${(LISTON_COLORES.find((x) => x.hex === l.color)?.nombre ?? '').toLowerCase()}`;
    const chongo = l.chongo === 'ninguno' ? ' sin chongo' : ` con chongo ${CHONGOS.find((x) => x.clave === l.chongo)?.nombre.toLowerCase()}`;
    return `Listón ${estilo}${color}${chongo}`;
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
    if (estado.liston.estilo !== 'ninguno') ls.push({ texto: descripcionListon(), monto: 0, incluido: 'Incluido' });
    if (estado.tarjeta.activa && plantillaActual()) ls.push({ texto: `Tarjeta «${plantillaActual().nombre}»`, monto: 0, incluido: 'Incluida' });
    return ls;
}

const sumar = (ls) => Math.round(ls.reduce((a, l) => a + l.monto, 0) * 100) / 100;
const htmlLineas = (ls) => ls.map((l) => `<li><span>${escaparHtml(l.texto)}</span><span>${l.incluido && !l.monto ? l.incluido : fmt(l.monto)}</span></li>`).join('');

function render() {
    const c = cuenta(), n = estado.stems.length, base = INS[estado.base];

    for (const i of [...catalogo.flores, ...catalogo.follajes]) {
        const k = c[i.id] ?? 0, fila = document.getElementById(`crFila${i.id}`);
        const campo = fila.querySelector('.cr-cantidad');
        if (document.activeElement !== campo) campo.value = k;
        fila.classList.toggle('cr-activo', k > 0);
        fila.querySelector('[data-accion="menos"]').disabled = k === 0;
    }
    for (const i of catalogo.complementos) {
        const k = estado.comps[i.id] ?? 0, fila = document.getElementById(`crFila${i.id}`);
        const campo = fila.querySelector('.cr-cantidad');
        if (document.activeElement !== campo) campo.value = k;
        fila.classList.toggle('cr-activo', k > 0);
        fila.querySelector('[data-accion="menos"]').disabled = k === 0;
        fila.querySelector('[data-accion="mas"]').disabled = k >= (i.max_por_diseno ?? Infinity);
    }
    const d = base?.detalle_base;
    $('#crMedidorCuenta').textContent = `${n} ${n === 1 ? 'tallo' : 'tallos'}`;
    $('#crMedidorTexto').textContent = d ? `Sugerido para ${base.nombre.toLowerCase()}: ${d.capacidad_min_tallos} a ${d.capacidad_max_tallos}` : 'Agrega todas las flores que quieras';
    $('#crMedidor').classList.toggle('cr-lleno', !!d && n > d.capacidad_max_tallos);
    $('#crCasillas').innerHTML = n
        ? [...catalogo.flores, ...catalogo.follajes].filter((i) => c[i.id]).map((i) =>
            `<i style="flex:${c[i.id]};background:${i.def.color}" title="${escaparHtml(i.nombre)} × ${c[i.id]}"></i>`).join('')
        : '<i></i>';
    $('#crQuitarUltima').disabled = $('#crVaciar').disabled = n === 0;

    // Listón
    const yute = estado.liston.estilo === 'yute', sinListon = estado.liston.estilo === 'ninguno';
    $('#crListonColores').classList.toggle('cr-desactivado', yute || sinListon);
    $('#crListonColores').querySelectorAll('input').forEach((x) => { x.disabled = yute || sinListon; });
    $('#crChongos').classList.toggle('cr-desactivado', sinListon);
    $('#crChongos').querySelectorAll('input').forEach((x) => { x.disabled = sinListon; });
    const colorSel = LISTON_COLORES.find((x) => x.hex === estado.liston.color);
    $('#crListonColorNombre').textContent = yute ? '· natural' : `· ${colorSel?.nombre.toLowerCase() ?? ''}`;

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
    const id = Number(b.dataset.id), delta = b.dataset.accion === 'mas' ? 1 : -1;
    if (b.dataset.tipo === 'comp') fijarComplemento(id, (estado.comps[id] ?? 0) + delta);
    else if (delta > 0) agregar(id);
    else quitar(id);
});

document.querySelector('.cr-panel').addEventListener('change', (e) => {
    const campo = e.target.closest('.cr-cantidad');
    if (!campo) return;
    parar();
    const id = Number(campo.dataset.id);
    const n = Math.max(0, Math.floor(Number(campo.value) || 0));
    if (campo.dataset.tipo === 'comp') fijarComplemento(id, n);
    else fijarTallos(id, n);
    campo.value = campo.dataset.tipo === 'comp' ? (estado.comps[id] ?? 0) : (cuenta()[id] ?? 0);
});

$('#crBases').addEventListener('change', (e) => {
    parar();
    estado.base = Number(e.target.value);
    emitir();
});

$('#crListonEstilos').addEventListener('change', (e) => { estado.liston.estilo = e.target.value; emitir(); });
$('#crListonColores').addEventListener('change', (e) => { estado.liston.color = e.target.value; emitir(); });
$('#crChongos').addEventListener('change', (e) => { estado.liston.chongo = e.target.value; emitir(); });

$('#crSugerido').addEventListener('click', sugerido);
$('#crQuitarUltima').addEventListener('click', () => { parar(); if (estado.stems.length) { estado.stems.pop(); emitir(); } });
$('#crVaciar').addEventListener('click', () => { parar(); estado.stems = []; emitir(); });
let fotoUrl = null;
const nombreFoto = () => {
    const d = new Date(), p = (n) => String(n).padStart(2, '0');
    return `arreglo-zafiro-${d.getFullYear()}${p(d.getMonth() + 1)}${p(d.getDate())}-${p(d.getHours())}${p(d.getMinutes())}.png`;
};

async function abrirResumen({ carrito = false } = {}) {
    const ls = lineas();
    const fecha = new Date().toLocaleDateString('es-HN', { weekday: 'long', day: 'numeric', month: 'long' });
    $('#crModalMeta').textContent = `${estado.stems.length} ${estado.stems.length === 1 ? 'tallo' : 'tallos'} · ${fecha}`;
    $('#crModalLineas').innerHTML = htmlLineas(ls);
    $('#crModalTotal').textContent = fmt(sumar(ls));

    const t = estado.tarjeta, dedic = $('#crModalDedicatoria');
    const hayTexto = t.activa && (t.para.trim() || t.mensaje.trim() || t.firma.trim());
    dedic.hidden = !hayTexto;
    if (hayTexto) {
        dedic.innerHTML = `<small>Dedicatoria</small>${t.para.trim() ? `<b>Para ${escaparHtml(t.para.trim())}</b>` : ''}`
            + `${t.mensaje.trim() ? `<p>${escaparHtml(t.mensaje.trim()).replace(/\n/g, '<br>')}</p>` : ''}`
            + `${t.firma.trim() ? `<span>— ${escaparHtml(t.firma.trim())}</span>` : ''}`;
    }

    prepararGuardado(carrito);
    const foto = $('#crModalFoto'), descargar = $('#crDescargar');
    foto.hidden = false;
    foto.classList.add('cr-cargando-foto');
    descargar.classList.add('disabled');
    descargar.setAttribute('aria-disabled', 'true');
    bootstrap.Modal.getOrCreateInstance($('#crModal')).show();
    tiendaDelCarrito();

    const blob = await (window.Floral3D?.snapshot?.() ?? Promise.resolve(null)).catch(() => null);
    foto.classList.remove('cr-cargando-foto');
    if (fotoUrl) URL.revokeObjectURL(fotoUrl);
    fotoUrl = blob ? URL.createObjectURL(blob) : null;
    foto.hidden = !fotoUrl;
    if (fotoUrl) {
        $('#crModalImg').src = fotoUrl;
        descargar.href = fotoUrl;
        descargar.download = nombreFoto();
        descargar.classList.remove('disabled');
        descargar.removeAttribute('aria-disabled');
    }
}

$('#crResumen').addEventListener('click', () => abrirResumen());
$('#crAlCarrito').addEventListener('click', () => abrirResumen({ carrito: true }));

/* ---------- Guardar el diseño (disenos_personalizados) y añadirlo al carrito ---------- */
const panel = $('.cr-panel');
const SESION = {
    cliente: panel.dataset.cliente === '1',
    sesion: panel.dataset.sesion === '1',
    login: panel.dataset.login,
    carrito: panel.dataset.carritoPagina,
};
const BORRADOR = 'zafiro:creador:borrador';
let guardado = null, ocupado = false, tiendaConsultada = false, tiendaCarrito = null, nombreRecuperado = '';

function datosDiseno() {
    const t = estado.tarjeta, l = listonActual(), activa = !!(t.activa && t.plantilla);
    return {
        nombre: $('#crNombreDiseno').value.trim(),
        tienda_id: Number($('#crTienda').value) || null,
        base_id: estado.base,
        tallos: estado.stems.map((s) => s.id),
        complementos: Object.fromEntries(Object.entries(estado.comps).filter(([, n]) => n > 0)),
        liston: { estilo: estado.liston.estilo, color: estado.liston.color, chongo: estado.liston.chongo, hex: l.hex, descripcion: descripcionListon() },
        tarjeta: {
            activa,
            plantilla_id: activa ? t.plantilla : null,
            para: activa ? t.para.trim() : '',
            mensaje: activa ? t.mensaje.trim() : '',
            firma: activa ? t.firma.trim() : '',
        },
        camara: window.Floral3D?.camara?.() ?? null,
    };
}
const claveDiseno = (d) => JSON.stringify([d.nombre, d.tienda_id, d.base_id, d.tallos, d.complementos, d.liston, d.tarjeta]);

function mostrarEstado(tipo, html) {
    const caja = $('#crGuardarEstado');
    caja.hidden = !html;
    caja.className = `cr-guardar-estado${tipo === 'ok' ? ' cr-ok' : tipo === 'error' ? ' cr-error' : ''}`;
    const icono = tipo === 'ok' ? 'bi-check-circle-fill' : tipo === 'error' ? 'bi-exclamation-triangle-fill' : 'bi-hourglass-split';
    caja.innerHTML = html ? `<i class="bi ${icono}" aria-hidden="true"></i><span>${html}</span>` : '';
    if (html) caja.scrollIntoView({ behavior: REDUCIDO ? 'auto' : 'smooth', block: 'nearest' });
}

function actualizarBotonCarrito() {
    const boton = $('#crConfirmarCarrito');
    const mismo = guardado?.enCarrito && guardado.clave === claveDiseno(datosDiseno());
    boton.querySelector('span:last-child').textContent = mismo ? 'Añadir otra unidad' : 'Añadir al carrito';
    boton.disabled = ocupado || !estado.stems.length || !catalogo.tiendas.length;
}

function ocupar(on) {
    ocupado = on;
    const boton = $('#crConfirmarCarrito');
    boton.querySelector('.spinner-border').hidden = !on;
    boton.querySelector('.bi').hidden = on;
    $('#crNombreDiseno').disabled = $('#crTienda').disabled = on;
    actualizarBotonCarrito();
}

function prepararGuardado(resaltar) {
    const caja = $('#crGuardar');
    $('#crGuardarCampos').hidden = !SESION.cliente;
    $('#crGuardarSesion').hidden = SESION.cliente;
    $('#crGuardarSesionTexto').textContent = SESION.sesion
        ? 'Tu cuenta no es de cliente. Para guardar el diseño y comprarlo entra con una cuenta de cliente.'
        : 'Inicia sesión con tu cuenta de cliente para guardar tu diseño y añadirlo al carrito. Tu diseño no se pierde.';
    $('#crIniciarSesion').hidden = SESION.cliente || SESION.sesion;
    $('#crIniciarSesion').href = SESION.login;
    $('#crConfirmarCarrito').hidden = !SESION.cliente;
    $('#crVerCarrito').hidden = true;
    mostrarEstado(null, '');
    if (SESION.cliente && !estado.stems.length) mostrarEstado('error', 'Agrega al menos una flor o follaje para poder guardar tu diseño.');
    else if (SESION.cliente && !catalogo.tiendas.length) mostrarEstado('error', 'No hay sucursales disponibles en este momento.');
    actualizarBotonCarrito();
    caja.classList.toggle('cr-resaltar', !!resaltar);
    if (resaltar) setTimeout(() => caja.scrollIntoView({ behavior: REDUCIDO ? 'auto' : 'smooth', block: 'nearest' }), 380);
}

// Si el cliente ya tiene carrito, se propone la misma sucursal (el carrito es de una sola tienda)
async function tiendaDelCarrito() {
    if (!SESION.cliente || tiendaConsultada) return;
    tiendaConsultada = true;
    try {
        const r = await enviarJson('/api/carrito');
        const id = r?.datos?.tienda_id;
        if (id && r.datos.items?.length) tiendaCarrito = Number(id);
        if (id && [...$('#crTienda').options].some((o) => Number(o.value) === Number(id))) {
            $('#crTienda').value = id;
            actualizarBotonCarrito();
        }
    } catch { /* sin carrito todavía */ }
}

function mensajeDe(error, paso) {
    if (error?.estado === 403) return 'Esta acción es solo para cuentas de cliente.';
    if (error?.estado === 404 && paso !== 'guardar') return 'El carrito todavía no está disponible en el sistema.';
    if (error?.estado === 419) return 'La página expiró. Recárgala e intenta de nuevo; tu diseño no se pierde.';
    const primero = Object.values(error?.errors ?? {})[0];
    return escaparHtml((Array.isArray(primero) ? primero[0] : primero) ?? error?.mensaje ?? error?.message ?? 'Ocurrió un error. Intenta de nuevo.');
}

async function anadirAlCarrito() {
    if (ocupado) return;
    const d = datosDiseno();
    if (!d.tallos.length) return mostrarEstado('error', 'Agrega al menos una flor o follaje para poder guardar tu diseño.');
    if (!d.tienda_id) return mostrarEstado('error', 'No hay sucursales disponibles en este momento.');
    if (tiendaCarrito && tiendaCarrito !== d.tienda_id) {
        const nombre = catalogo.tiendas.find((t) => t.id === tiendaCarrito)?.nombre ?? 'otra sucursal';
        return mostrarEstado('error', `Tu carrito ya tiene productos de ${escaparHtml(nombre)}. Elige esa sucursal o termina esa compra primero.`);
    }

    let paso = 'guardar';
    ocupar(true);
    try {
        const clave = claveDiseno(d);
        if (!guardado || guardado.clave !== clave) {
            mostrarEstado(null, 'Guardando tu diseño…');
            const foto = await (window.Floral3D?.snapshot?.({ ancho: 1200, tipo: 'image/jpeg', calidad: .88 }) ?? Promise.resolve(null)).catch(() => null);
            if (!foto) throw { mensaje: 'No se pudo tomar la foto del diseño. Intenta de nuevo.' };
            const fd = new FormData();
            fd.append('datos', JSON.stringify(d));
            fd.append('imagen', foto, 'diseno.jpg');
            const r = await enviarJson('/api/creador/disenos', 'POST', fd);
            guardado = { clave, diseno: r.datos, enCarrito: false };
        }

        paso = 'carrito';
        mostrarEstado(null, 'Añadiendo al carrito…');
        const r = await enviarJson('/api/carrito/items', 'POST', { diseno_personalizado_id: guardado.diseno.id, cantidad: 1 });
        guardado.enCarrito = true;
        tiendaCarrito = Number(guardado.diseno.tienda_id);

        let aviso = '';
        const item = (r?.datos?.items ?? []).find((i) => Number(i.diseno_personalizado_id) === Number(guardado.diseno.id));
        if (item && d.tarjeta.activa) {
            paso = 'tarjeta';
            await enviarJson(`/api/carrito/items/${item.id}`, 'PATCH', {
                plantilla_tarjeta_id: d.tarjeta.plantilla_id,
                dedicatoria_para: d.tarjeta.para || null,
                dedicatoria_mensaje: d.tarjeta.mensaje || null,
                dedicatoria_firma: d.tarjeta.firma || null,
            }).catch((e) => { aviso = ` La dedicatoria no se pudo guardar (${mensajeDe(e, paso)}); puedes escribirla en el carrito.`; });
        }

        window.dispatchEvent(new CustomEvent('zafiro:carrito-actualizado', { detail: r }));
        mostrarEstado('ok', `¡Listo! «${escaparHtml(guardado.diseno.nombre)}» está en tu carrito por ${fmt(guardado.diseno.precio)}.${aviso}`);
        if (SESION.carrito) { $('#crVerCarrito').href = SESION.carrito; $('#crVerCarrito').hidden = false; }
    } catch (error) {
        if (error?.estado === 401) {
            guardarBorrador();
            window.location.href = SESION.login;
            return;
        }
        const previo = paso !== 'guardar' ? 'Tu diseño quedó guardado, pero no se pudo añadir al carrito: ' : '';
        mostrarEstado('error', previo + mensajeDe(error, paso));
    } finally {
        ocupar(false);
    }
}

$('#crConfirmarCarrito').addEventListener('click', anadirAlCarrito);
$('#crNombreDiseno').addEventListener('input', actualizarBotonCarrito);
$('#crTienda').addEventListener('change', actualizarBotonCarrito);
$('#crIniciarSesion').addEventListener('click', guardarBorrador);

// Borrador: el diseño se conserva mientras el cliente inicia sesión
function guardarBorrador() {
    try {
        localStorage.setItem(BORRADOR, JSON.stringify({
            t: Date.now(),
            base: estado.base,
            tallos: estado.stems.map((s) => s.id),
            comps: estado.comps,
            liston: estado.liston,
            tarjeta: estado.tarjeta,
            nombre: $('#crNombreDiseno').value,
        }));
    } catch { /* almacenamiento no disponible */ }
}

function restaurarBorrador() {
    let b = null;
    try {
        b = JSON.parse(localStorage.getItem(BORRADOR) ?? 'null');
        localStorage.removeItem(BORRADOR);
    } catch { return false; }
    if (!b || Date.now() - (b.t ?? 0) > 86400000) return false;

    if (INS[b.base]?.forma) estado.base = b.base;
    estado.stems = (b.tallos ?? []).filter((id) => INS[id]?.def).map((id) => ({ uid: uid++, id }));
    estado.comps = Object.fromEntries(Object.entries(b.comps ?? {}).filter(([id, n]) => INS[id]?.extra && n > 0)
        .map(([id, n]) => [id, Math.min(n, INS[id].max_por_diseno ?? n)]));
    const l = b.liston ?? {};
    if (LISTON_ESTILOS.some((e) => e.clave === l.estilo)) estado.liston.estilo = l.estilo;
    if (LISTON_COLORES.some((c) => c.hex === l.color)) estado.liston.color = l.color;
    if (CHONGOS.some((c) => c.clave === l.chongo)) estado.liston.chongo = l.chongo;
    const t = b.tarjeta ?? {};
    estado.tarjeta.activa = t.activa !== false && catalogo.plantillas.length > 0;
    if (catalogo.plantillas.some((p) => p.id === t.plantilla)) estado.tarjeta.plantilla = t.plantilla;
    for (const k of ['para', 'mensaje', 'firma']) estado.tarjeta[k] = String(t[k] ?? '');
    nombreRecuperado = String(b.nombre ?? '');
    return estado.stems.length > 0 || Object.keys(estado.comps).length > 0;
}

function aplicarBorradorEnPanel() {
    const t = estado.tarjeta;
    $('#crPara').value = t.para; $('#crMensaje').value = t.mensaje; $('#crFirma').value = t.firma;
    $('#crMensajeCuenta').textContent = `${t.mensaje.length} / ${$('#crMensaje').maxLength}`;
    $('#crTarjetaActiva').checked = t.activa;
    $('#crTarjetaCuerpo').hidden = !t.activa;
    $('#crNombreDiseno').value = nombreRecuperado;
    redibujarTarjeta();
}

const btnGirar = $('#crGirar');
btnGirar.setAttribute('aria-pressed', String(!REDUCIDO));
btnGirar.addEventListener('click', () => {
    const on = btnGirar.getAttribute('aria-pressed') !== 'true';
    btnGirar.setAttribute('aria-pressed', String(on));
    window.Floral3D?.setAutoRotate(on);
});
$('#crCentrar').addEventListener('click', () => window.Floral3D?.home());
if (matchMedia('(pointer: coarse)').matches) $('#crPista').textContent = 'Desliza para girar · Pellizca para acercar · Toca la tarjeta para escribir';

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

    const recuperado = restaurarBorrador();
    pintarListas();
    iniciarTarjeta();
    $('#crTienda').innerHTML = catalogo.tiendas.map((t) => `<option value="${t.id}">${escaparHtml(t.nombre)}</option>`).join('');
    $('#crTiendaCampo').hidden = catalogo.tiendas.length < 2;
    if (recuperado) aplicarBorradorEnPanel();
    render();
    window.Floral = {
        estado, INS, bus, tarjeta, listo: true,
        liston: listonActual,
        enfocarTarjeta,
        ready() { cargando.classList.add('cr-listo'); },
        fail: fallar,
    };
    window.dispatchEvent(new Event('floral:listo'));
    if (recuperado) aviso(SESION.cliente ? 'Recuperamos el diseño que estabas armando. Ya puedes añadirlo al carrito.' : 'Recuperamos el diseño que estabas armando.');

    setTimeout(() => {
        if (!window.Floral3D) fallar('No se pudo cargar la vista 3D (usa three.js desde internet). El cotizador sigue funcionando.');
    }, 25000);
}

iniciar();
