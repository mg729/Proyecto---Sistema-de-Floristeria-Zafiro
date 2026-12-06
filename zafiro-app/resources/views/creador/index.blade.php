@extends('layouts.publico')

@section('title', 'Crea tu arreglo · Floristería Zafiro')

@section('content')
<style>
    :root { --zf-verde: var(--zf-musgo); --zf-fondo: var(--zf-hueso); }
    .zf-chip { display: inline-block; background: var(--zf-gris-rosado); color: var(--zf-verde); border-radius: 10px; padding: 2px 10px; font-size: 12px; font-weight: 700; }
    .cr-pagina .card { border: 0; border-radius: 12px; }
    .cr-pagina .btn, #crModal .btn { border-radius: 26px; font-weight: 700; }
    .cr-pagina .btn-primary, #crModal .btn-primary {
        --bs-btn-color: var(--zf-fondo); --bs-btn-bg: var(--zf-verde); --bs-btn-border-color: var(--zf-verde);
        --bs-btn-hover-color: var(--zf-fondo); --bs-btn-hover-bg: #2B4625; --bs-btn-hover-border-color: #2B4625;
        --bs-btn-active-bg: #2B4625; --bs-btn-active-border-color: #2B4625;
        --bs-btn-disabled-bg: var(--zf-verde); --bs-btn-disabled-border-color: var(--zf-verde);
    }
    .cr-pagina .btn-outline-primary, #crModal .btn-outline-primary {
        --bs-btn-color: var(--zf-verde); --bs-btn-border-color: var(--zf-verde);
        --bs-btn-hover-color: var(--zf-fondo); --bs-btn-hover-bg: var(--zf-verde); --bs-btn-hover-border-color: var(--zf-verde);
        --bs-btn-active-bg: var(--zf-verde); --bs-btn-active-border-color: var(--zf-verde);
        --bs-btn-disabled-color: var(--zf-verde); --bs-btn-disabled-border-color: var(--zf-verde);
        border-width: 2px;
    }
    .cr-pagina .btn-suave, #crModal .btn-suave {
        --bs-btn-color: var(--zf-verde); --bs-btn-border-color: var(--zf-rosa-suave);
        --bs-btn-hover-color: var(--zf-verde); --bs-btn-hover-bg: var(--zf-rosa-suave); --bs-btn-hover-border-color: var(--zf-rosa-suave);
        --bs-btn-active-bg: var(--zf-rosa-suave); --bs-btn-active-border-color: var(--zf-rosa-suave);
        border-width: 2px; background: transparent;
    }
    .zf-jardin { display: none !important; }
    .cr-app {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(340px, 420px);
        gap: 16px;
        height: calc(100vh - 130px);
        min-height: 600px;
    }

    .cr-escena {
        position: relative;
        min-height: 0;
        border-radius: 16px;
        overflow: hidden;
        isolation: isolate;
        background: radial-gradient(110% 85% at 50% 32%, #b9c7b3 0%, #7d9478 100%);
    }
    #crCanvas { position: absolute; inset: 0; width: 100%; height: 100%; display: block; cursor: grab; }
    #crCanvas:active { cursor: grabbing; }
    .cr-arriba { position: absolute; top: 16px; right: 16px; z-index: 2; pointer-events: none; }
    .cr-arriba .zf-chip { font-size: 14px; padding: 6px 14px; background: var(--zf-blanco); }
    .cr-abajo {
        position: absolute; left: 18px; right: 16px; bottom: 16px; z-index: 2;
        display: flex; justify-content: space-between; align-items: flex-end; gap: 12px;
    }
    .cr-pista { margin: 0; font-size: 13px; transition: opacity .4s; }
    .cr-pista.cr-oculta { opacity: 0; }
    .cr-herramientas { display: flex; gap: 6px; margin-left: auto; }
    .cr-herramientas .btn { background: var(--zf-blanco); }
    .cr-herramientas .btn[aria-pressed="true"] { background: var(--zf-verde); border-color: var(--zf-verde); color: var(--zf-fondo); }
    .cr-aviso {
        position: absolute; left: 50%; bottom: 74px; z-index: 3;
        transform: translate(-50%, 8px); opacity: 0; pointer-events: none;
        max-width: calc(100% - 32px); padding: 10px 16px; border-radius: 12px; text-align: center;
        background: var(--zf-verde); color: var(--zf-fondo); font-size: 14px; font-weight: 600;
        transition: opacity .2s, transform .2s;
    }
    .cr-aviso.cr-ver { opacity: 1; transform: translate(-50%, 0); }
    .cr-cargando {
        position: absolute; inset: 0; z-index: 1; padding: 24px; text-align: center;
        display: grid; place-content: center; justify-items: center; gap: 12px;
        transition: opacity .5s;
    }
    .cr-cargando.cr-listo { opacity: 0; pointer-events: none; }
    .cr-cargando p { margin: 0; max-width: 34ch; }
    .cr-cargando .spinner-border { color: var(--zf-rosa-antiguo); }
    .cr-cargando.cr-error .spinner-border { display: none; }
    .cr-panel { min-height: 0; display: flex; flex-direction: column; overflow: hidden; }
    .cr-panel-scroll { flex: 1; min-height: 0; overflow-y: auto; padding: 22px; display: flex; flex-direction: column; gap: 24px; }
    .cr-panel h1 { font-size: 30px; }
    .cr-paso { display: flex; flex-direction: column; gap: 10px; }
    .cr-paso-h { display: flex; align-items: center; gap: 10px; }
    .cr-paso-h h2 { font-size: 20px; margin: 0; }
    .cr-num {
        width: 26px; height: 26px; flex: none; border-radius: 50%;
        display: grid; place-items: center;
        background: var(--zf-rosa-suave); font-weight: 700; font-size: 13px;
    }

    .cr-bases { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .cr-opcion {
        position: relative; display: grid; grid-template-columns: 36px minmax(0, 1fr); gap: 10px; align-items: center;
        padding: 10px 12px; border: 2px solid var(--zf-rosa-suave); border-radius: 12px; cursor: pointer;
        transition: border-color .15s, background-color .15s;
    }
    .cr-opcion input { position: absolute; opacity: 0; pointer-events: none; }
    .cr-opcion:has(input:checked) { border-color: var(--zf-rosa-antiguo); background: var(--zf-gris-rosado); }
    .cr-opcion:has(input:focus-visible) { outline: 2px solid var(--zf-rosa-antiguo); outline-offset: 2px; }
    .cr-opcion svg { width: 36px; height: 40px; }
    .cr-opcion b, .cr-item b { display: block; font-size: 14px; line-height: 1.25; }
    .cr-opcion small, .cr-item small { display: block; font-size: 12.5px; }

    .cr-medidor { display: flex; flex-direction: column; gap: 8px; padding: 10px 12px; border-radius: 12px; background: var(--zf-gris-rosado); }
    .cr-medidor-top { display: flex; justify-content: space-between; gap: 8px; font-size: 13px; }
    .cr-medidor.cr-lleno b { color: var(--zf-rosa-antiguo); }
    .cr-medidor.cr-sacudir { animation: crSacudir .42s; }
    @keyframes crSacudir { 20% { transform: translateX(-5px); } 45% { transform: translateX(5px); } 70% { transform: translateX(-2px); } }
    .cr-casillas { display: flex; gap: 2px; height: 8px; border-radius: 4px; overflow: hidden; background: #ECE7E8; }
    .cr-casillas i { flex: 1; min-width: 3px; height: 100%; box-shadow: inset 0 0 0 1px rgba(0,0,0,.08); transition: flex-grow .25s; }
    .cr-casillas i:only-child:not([style]) { background: #ECE7E8; box-shadow: none; }

    .cr-lista { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 6px; }
    .cr-item {
        display: grid; grid-template-columns: 32px minmax(0, 1fr) auto; gap: 10px; align-items: center;
        padding: 7px 7px 7px 10px; border: 2px solid var(--zf-rosa-suave); border-radius: 12px;
        transition: border-color .15s, background-color .15s;
    }
    .cr-item.cr-activo { border-color: var(--zf-rosa-antiguo); background: var(--zf-gris-rosado); }
    .cr-icono svg { width: 30px; height: 30px; display: block; }
    .cr-icono .bi { font-size: 22px; }
    .cr-contador { display: flex; align-items: center; gap: 2px; padding: 3px; border-radius: 999px; background: var(--zf-gris-rosado); }
    .cr-contador button {
        width: 30px; height: 30px; border: 0; border-radius: 50%;
        background: var(--zf-blanco); color: var(--zf-verde); font-size: 18px; font-weight: 700; line-height: 1;
    }
    .cr-contador button:hover:not(:disabled) { background: var(--zf-verde); color: var(--zf-fondo); }
    .cr-contador button:disabled { opacity: .35; cursor: not-allowed; }
    .cr-contador output { min-width: 22px; text-align: center; font-weight: 700; }
    .cr-cantidad {
        width: 40px; border: 0; background: transparent; text-align: center; font-weight: 700; color: var(--zf-verde);
        -moz-appearance: textfield; appearance: textfield;
    }
    .cr-cantidad::-webkit-outer-spin-button, .cr-cantidad::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .cr-cantidad:focus { outline: 2px solid var(--zf-rosa-antiguo); border-radius: 8px; }
    .cr-acciones { display: flex; flex-wrap: wrap; gap: 6px; }
    .cr-ticket { padding: 16px 22px 18px; border-top: 2px dashed var(--zf-rosa-suave); display: flex; flex-direction: column; gap: 12px; }
    .cr-ticket summary { cursor: pointer; font-size: 13px; }
    .cr-lineas { list-style: none; margin: 10px 0 0; padding: 0; display: flex; flex-direction: column; gap: 5px; max-height: 170px; overflow: auto; font-size: 13.5px; }
    .cr-lineas li { display: flex; justify-content: space-between; gap: 12px; }
    .cr-lineas li span:last-child { white-space: nowrap; }
    .cr-total { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; }
    .cr-total span { font-weight: 700; }
    .cr-total strong { font-family: var(--zf-fuente-titulos); font-size: 30px; font-weight: 600; }
    .cr-botones { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 8px; }
    .cr-guardar {
        margin-top: 16px; padding: 14px; border-radius: 12px;
        border: 2px solid var(--zf-rosa-suave); background: var(--zf-blanco);
        scroll-margin-top: 12px; transition: border-color .2s, box-shadow .2s;
    }
    .cr-guardar.cr-resaltar { border-color: var(--zf-rosa-antiguo); box-shadow: 0 0 0 4px rgba(196, 69, 90, .12); }
    .cr-guardar-sesion, .cr-guardar-estado { display: flex; gap: 10px; align-items: flex-start; font-size: 14px; border-radius: 10px; padding: 10px 12px; margin-top: 10px; }
    .cr-guardar-sesion[hidden], .cr-guardar-estado[hidden] { display: none; }
    .cr-guardar-sesion { background: var(--zf-gris-rosado); }
    .cr-guardar-estado.cr-ok { background: #DCEBD7; }
    .cr-guardar-estado.cr-error { background: #F8D7DB; color: #8E2236; }
    .cr-guardar-estado .bi, .cr-guardar-sesion .bi { font-size: 18px; line-height: 1.2; }
    #crModal .modal-footer { flex-wrap: wrap; gap: 6px; }
    #crModal .modal-footer > * { margin: 0; }
    .cr-modal-foto {
        position: relative; aspect-ratio: 4 / 3; margin-bottom: 12px; border-radius: 12px; overflow: hidden;
        background: radial-gradient(110% 85% at 50% 32%, #b9c7b3 0%, #7d9478 100%);
    }
    .cr-modal-foto img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .cr-modal-foto.cr-cargando-foto img { opacity: 0; }
    .cr-modal-foto.cr-cargando-foto::after {
        content: ''; position: absolute; inset: 50% auto auto 50%; width: 32px; height: 32px; margin: -16px 0 0 -16px;
        border: 3px solid var(--zf-fondo); border-right-color: transparent; border-radius: 50%; animation: crGiro .8s linear infinite;
    }
    @keyframes crGiro { to { transform: rotate(360deg); } }
    .cr-dedicatoria {
        margin: 0 0 12px; padding: 12px 14px; border-radius: 12px; background: var(--zf-gris-rosado);
        display: flex; flex-direction: column; gap: 4px; font-size: 14px;
    }
    .cr-dedicatoria small { font-weight: 700; text-transform: uppercase; letter-spacing: .04em; font-size: 11px; }
    .cr-dedicatoria p { margin: 0; white-space: normal; overflow-wrap: anywhere; }
    .cr-dedicatoria span { align-self: flex-end; }
    .cr-etiqueta { display: block; font-weight: 700; font-size: 13px; margin-bottom: 6px; }
    .cr-chips { display: flex; flex-wrap: wrap; gap: 6px; }
    .cr-chip-op { position: relative; cursor: pointer; }
    .cr-chip-op input { position: absolute; opacity: 0; pointer-events: none; }
    .cr-chip-op span {
        display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px;
        border: 2px solid var(--zf-rosa-suave); font-size: 13px; font-weight: 600; transition: border-color .15s, background-color .15s;
    }
    .cr-chip-op span svg { width: 18px; height: 18px; color: var(--zf-rosa-antiguo); }
    .cr-chip-op input:checked + span { border-color: var(--zf-rosa-antiguo); background: var(--zf-gris-rosado); }
    .cr-chip-op input:focus-visible + span { outline: 2px solid var(--zf-rosa-antiguo); outline-offset: 2px; }
    .cr-colores { display: flex; flex-wrap: wrap; gap: 8px; }
    .cr-color { position: relative; cursor: pointer; }
    .cr-color input { position: absolute; opacity: 0; pointer-events: none; }
    .cr-color span {
        display: grid; place-items: center; width: 30px; height: 30px; border-radius: 50%;
        background: var(--c); box-shadow: inset 0 0 0 1px rgba(0,0,0,.15), inset 0 -6px 10px rgba(0,0,0,.12), inset 0 5px 8px rgba(255,255,255,.35);
        transition: transform .15s, box-shadow .15s;
    }
    .cr-color-auto span { background: conic-gradient(#C4455A, #F1C40F, #7DA27E, #5DADE2, #8E44AD, #C4455A); color: #fff; font-size: 14px; }
    .cr-color input:checked + span { transform: scale(1.08); box-shadow: 0 0 0 2px var(--zf-blanco), 0 0 0 4px var(--zf-rosa-antiguo); }
    .cr-color input:focus-visible + span { outline: 2px solid var(--zf-verde); outline-offset: 4px; }
    .cr-desactivado { opacity: .4; pointer-events: none; }
    .cr-plantillas { display: grid; grid-auto-flow: column; grid-auto-columns: 112px; gap: 8px; overflow-x: auto; padding: 2px 2px 8px; scroll-snap-type: x proximity; }
    .cr-plantilla { position: relative; cursor: pointer; scroll-snap-align: start; display: flex; flex-direction: column; gap: 4px; }
    .cr-plantilla input { position: absolute; opacity: 0; pointer-events: none; }
    .cr-plantilla canvas {
        width: 112px; height: 78px; border-radius: 8px; display: block;
        border: 2px solid var(--zf-rosa-suave); transition: border-color .15s, transform .15s;
    }
    .cr-plantilla input:checked + canvas { border-color: var(--zf-rosa-antiguo); transform: translateY(-2px); }
    .cr-plantilla input:focus-visible + canvas { outline: 2px solid var(--zf-verde); outline-offset: 2px; }
    .cr-plantilla span { font-size: 11.5px; line-height: 1.2; text-align: center; }
    .cr-tarjeta {
        position: relative; width: 100%; aspect-ratio: 1200 / 840; border-radius: 10px; overflow: hidden;
        box-shadow: 0 10px 24px -10px rgba(56, 90, 48, .45), 0 0 0 1px rgba(0,0,0,.05);
        transform: rotate(-.6deg);
        --cr-fuente: Georgia, serif; --cr-tinta: #333; --cr-tam-mensaje: 22px; --cr-tam-linea: 18px;
    }
    .cr-tarjeta canvas { position: absolute; inset: 0; width: 100%; height: 100%; }
    .cr-tarjeta input, .cr-tarjeta textarea {
        border: 0; background: transparent; text-align: center;
        font-family: var(--cr-fuente); color: var(--cr-tinta); padding: 0; border-radius: 6px; resize: none;
    }
    .cr-t-linea {
        position: absolute; left: 10%; width: 80%; height: 12%; margin: 0;
        display: flex; align-items: center; justify-content: center; gap: .3em;
        font-family: var(--cr-fuente); color: var(--cr-tinta); font-size: var(--cr-tam-linea);
    }
    .cr-t-linea input { font-size: inherit; height: 100%; field-sizing: content; min-width: 5ch; max-width: 72%; flex: none; text-align: left; }
    @supports not (field-sizing: content) { .cr-t-linea input { width: 0; flex: 0 1 60%; } }
    .cr-t-linea span { flex: none; }
    .cr-t-para { top: 14%; }
    .cr-t-firma { top: 80%; }
    .cr-t-mensaje { position: absolute; top: 30%; left: 12%; width: 76%; height: 46%; font-size: var(--cr-tam-mensaje); line-height: 1.28; overflow: hidden; }
    .cr-tarjeta input::placeholder, .cr-tarjeta textarea::placeholder { color: var(--cr-tinta); opacity: .38; }
    .cr-tarjeta input:hover, .cr-tarjeta textarea:hover { background: rgba(255,255,255,.35); }
    .cr-t-linea:not(:focus-within):has(input:placeholder-shown) span { opacity: .38; }
    .cr-tarjeta input:focus, .cr-tarjeta textarea:focus { outline: 2px dashed var(--cr-tinta); outline-offset: 2px; background: rgba(255,255,255,.45); }
    .cr-tarjeta-pie { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
    .cr-tarjeta-cuerpo { display: flex; flex-direction: column; gap: 10px; }
    .cr-tarjeta-cuerpo[hidden] { display: none; }
    .cr-paso-h .form-switch { margin: 0 0 0 auto; display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; }
    .cr-paso-h .form-switch .form-check-input { margin: 0; float: none; }

    @media (max-width: 991.98px) {
        .cr-app { grid-template-columns: minmax(0, 1fr); height: auto; }
        .cr-escena { height: min(60vh, 520px); min-height: 340px; }
        .cr-panel { overflow: visible; }
        .cr-panel-scroll { overflow: visible; }
        .cr-pista { display: none; }
    }
    @media (prefers-reduced-motion: reduce) {
        .cr-app *, .cr-app *::before, .cr-app *::after { transition: none !important; animation: none !important; }
    }
</style>

<div class="container-fluid px-3 px-lg-5 py-4 cr-pagina">
  <div class="cr-app">
    <section class="cr-escena" id="crEscena" aria-label="Vista 3D del arreglo">
        <canvas id="crCanvas" role="img" aria-label="Modelo 3D del arreglo. Arrastra para girarlo, usa la rueda para acercarte y toca la tarjeta para escribir en ella."></canvas>

        <div class="cr-arriba">
            <span class="zf-chip" id="crPildora" aria-live="polite">0 tallos · L 0.00</span>
        </div>

        <div class="cr-abajo">
            <p class="cr-pista" id="crPista">Arrastra para girar · Rueda para acercar</p>
            <div class="cr-herramientas">
                <button type="button" class="btn btn-sm btn-suave" id="crGirar" aria-pressed="true">
                    <i class="bi bi-arrow-repeat"></i> Giro automático
                </button>
                <button type="button" class="btn btn-sm btn-suave" id="crCentrar">
                    <i class="bi bi-bullseye"></i> Centrar vista
                </button>
            </div>
        </div>

        <div class="cr-aviso" id="crAviso" role="status" aria-live="polite"></div>
        <div class="cr-cargando" id="crCargando">
            <div class="spinner-border" role="status"></div>
            <p id="crCargandoTexto">Preparando el taller 3D…</p>
        </div>
    </section>

    <aside class="card cr-panel" aria-label="Tu diseño"
        data-cliente="{{ auth()->user()?->esCliente() ? '1' : '0' }}"
        data-sesion="{{ auth()->check() ? '1' : '0' }}"
        data-login="{{ route('creador.entrar') }}"
        data-carrito-pagina="{{ Route::has('carrito') ? route('carrito') : '' }}">
        <div class="cr-panel-scroll">
            <header>
                <h1 class="mb-1">Crea tu arreglo</h1>
                <p class="mb-0">Elige la base, las flores, el follaje, los complementos, el listón y tu tarjeta. El modelo 3D y el total cambian al instante.</p>
            </header>

            <section class="cr-paso" aria-labelledby="crTituloBase">
                <div class="cr-paso-h"><span class="cr-num">1</span><h2 id="crTituloBase">Base</h2></div>
                <div class="cr-bases" id="crBases" role="radiogroup" aria-labelledby="crTituloBase"></div>
            </section>

            <section class="cr-paso" aria-labelledby="crTituloFlores">
                <div class="cr-paso-h"><span class="cr-num">2</span><h2 id="crTituloFlores">Flores</h2></div>
                <div class="cr-medidor" id="crMedidor">
                    <div class="cr-medidor-top"><span id="crMedidorTexto">Agrega todas las flores que quieras</span><b id="crMedidorCuenta">0 tallos</b></div>
                    <div class="cr-casillas" id="crCasillas" aria-hidden="true"></div>
                </div>
                <ul class="cr-lista" id="crFlores"></ul>
                <div class="cr-acciones">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="crSugerido"><i class="bi bi-stars"></i> Armar sugerido</button>
                    <button type="button" class="btn btn-sm btn-suave" id="crQuitarUltima">Quitar último</button>
                    <button type="button" class="btn btn-sm btn-suave" id="crVaciar">Vaciar</button>
                </div>
            </section>

            <section class="cr-paso" aria-labelledby="crTituloFollajes">
                <div class="cr-paso-h"><span class="cr-num">3</span><h2 id="crTituloFollajes">Follaje</h2></div>
                <ul class="cr-lista" id="crFollajes"></ul>
            </section>

            <section class="cr-paso" aria-labelledby="crTituloComplementos">
                <div class="cr-paso-h"><span class="cr-num">4</span><h2 id="crTituloComplementos">Complementos</h2></div>
                <ul class="cr-lista" id="crComplementos"></ul>
            </section>

            <section class="cr-paso" aria-labelledby="crTituloListon">
                <div class="cr-paso-h"><span class="cr-num">5</span><h2 id="crTituloListon">Listón y chongo</h2></div>
                <p class="small mb-0">Decora la base con un listón y su chongo. Sin costo adicional.</p>
                <div>
                    <span class="cr-etiqueta" id="crEtiquetaEstilo">Tipo de listón</span>
                    <div class="cr-chips" id="crListonEstilos" role="radiogroup" aria-labelledby="crEtiquetaEstilo"></div>
                </div>
                <div>
                    <span class="cr-etiqueta" id="crEtiquetaColor">Color <span class="fw-normal" id="crListonColorNombre"></span></span>
                    <div class="cr-colores" id="crListonColores" role="radiogroup" aria-labelledby="crEtiquetaColor"></div>
                </div>
                <div>
                    <span class="cr-etiqueta" id="crEtiquetaChongo">Chongo</span>
                    <div class="cr-chips" id="crChongos" role="radiogroup" aria-labelledby="crEtiquetaChongo"></div>
                </div>
            </section>

            <section class="cr-paso" id="crSeccionTarjeta" aria-labelledby="crTituloTarjeta">
                <div class="cr-paso-h">
                    <span class="cr-num">6</span><h2 id="crTituloTarjeta">Tarjeta</h2>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="crTarjetaActiva" checked>
                        <label class="form-check-label" for="crTarjetaActiva">Incluir</label>
                    </div>
                </div>
                <p class="small mb-0" id="crTarjetaNota">Viene incluida en todo arreglo. Elige un diseño y escribe directamente sobre la tarjeta.</p>
                <div class="cr-tarjeta-cuerpo" id="crTarjetaCuerpo">
                    <select class="form-select form-select-sm" id="crOcasion" aria-label="Filtrar diseños por ocasión"></select>
                    <div class="cr-plantillas" id="crPlantillas" role="radiogroup" aria-label="Diseño de la tarjeta"></div>
                    {{-- Largo máximo = columnas dedicatoria_para (100), dedicatoria_mensaje (500) y dedicatoria_firma (100) de carrito_items --}}
                    <div class="cr-tarjeta" id="crTarjeta">
                        <canvas id="crTarjetaFondo" aria-hidden="true"></canvas>
                        <label class="cr-t-linea cr-t-para"><span>Para</span><input type="text" id="crPara" maxlength="100" placeholder="nombre" aria-label="Para" autocomplete="off"></label>
                        <textarea class="cr-t-mensaje" id="crMensaje" maxlength="500" placeholder="Escribe aquí tu mensaje" aria-label="Mensaje de la tarjeta"></textarea>
                        <label class="cr-t-linea cr-t-firma"><span>—</span><input type="text" id="crFirma" maxlength="100" placeholder="tu nombre" aria-label="Firma" autocomplete="off"></label>
                    </div>
                    <div class="cr-tarjeta-pie">
                        <small id="crMensajeCuenta">0 / 500</small>
                        <button type="button" class="btn btn-sm btn-suave" id="crVerTarjeta"><i class="bi bi-eye"></i> Ver en 3D</button>
                    </div>
                </div>
            </section>
        </div>

        <footer class="cr-ticket">
            <details>
                <summary id="crDesglose">Ver desglose</summary>
                <ul class="cr-lineas" id="crLineas"></ul>
            </details>
            <div class="cr-total"><span>Total</span><strong id="crTotal" aria-live="polite">L 0.00</strong></div>
            <div class="cr-botones">
                <button type="button" class="btn btn-suave" id="crResumen">
                    <i class="bi bi-receipt"></i> Resumen
                </button>
                <button type="button" class="btn btn-primary" id="crAlCarrito">
                    <i class="bi bi-bag-plus"></i> Añadir al carrito
                </button>
            </div>
        </footer>
    </aside>
</div>
</div>

<div class="modal fade" id="crModal" tabindex="-1" aria-labelledby="crModalTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="crModalTitulo">Resumen de tu arreglo</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="cr-modal-foto" id="crModalFoto"><img id="crModalImg" alt="Vista del arreglo diseñado"></div>
                <div class="cr-dedicatoria" id="crModalDedicatoria" hidden></div>
                <p class="small mb-2" id="crModalMeta"></p>
                <ul class="cr-lineas" id="crModalLineas"></ul>
                <div class="cr-total mt-3"><span>Total</span><strong id="crModalTotal"></strong></div>
                <p class="small mt-2 mb-0">El total no incluye envío ni ISV; se calculan al pagar.</p>

                <section class="cr-guardar" id="crGuardar" aria-labelledby="crGuardarTitulo">
                    <h3 class="fs-6 mb-1" id="crGuardarTitulo">Guardar y añadir al carrito</h3>
                    <p class="small mb-2">Tu diseño queda guardado con su foto, sus flores y su tarjeta para que la florista lo arme tal cual.</p>
                    <div id="crGuardarCampos">
                        <label class="form-label" for="crNombreDiseno">Nombre de tu diseño</label>
                        <input type="text" class="form-control" id="crNombreDiseno" maxlength="100" placeholder="Mi arreglo" autocomplete="off">
                        <div id="crTiendaCampo" class="mt-2">
                            <label class="form-label" for="crTienda">Sucursal que lo prepara</label>
                            <select class="form-select" id="crTienda"></select>
                        </div>
                    </div>
                    <div class="cr-guardar-sesion" id="crGuardarSesion" hidden>
                        <i class="bi bi-person-lock"></i>
                        <span id="crGuardarSesionTexto">Inicia sesión con tu cuenta de cliente para guardar tu diseño y añadirlo al carrito. Tu diseño no se pierde.</span>
                    </div>
                    <div class="cr-guardar-estado" id="crGuardarEstado" role="status" aria-live="polite" hidden></div>
                </section>
            </div>
            <div class="modal-footer">
                <a class="btn btn-outline-primary disabled" id="crDescargar" href="#" download aria-disabled="true">
                    <i class="bi bi-download"></i> Descargar foto (PNG)
                </a>
                <button type="button" class="btn btn-suave" data-bs-dismiss="modal">Seguir diseñando</button>
                <a class="btn btn-primary" id="crIniciarSesion" href="#" hidden><i class="bi bi-box-arrow-in-right"></i> Iniciar sesión</a>
                <a class="btn btn-outline-primary" id="crVerCarrito" href="#" hidden><i class="bi bi-bag"></i> Ver carrito</a>
                <button type="button" class="btn btn-primary" id="crConfirmarCarrito">
                    <span class="spinner-border spinner-border-sm me-1" aria-hidden="true" hidden></span>
                    <i class="bi bi-bag-plus"></i> <span>Añadir al carrito</span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/i3-utilidades.js') }}"></script>
    <script type="importmap">
    { "imports": {
        "three": "https://cdn.jsdelivr.net/npm/three@0.165.0/build/three.module.js",
        "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.165.0/examples/jsm/"
    } }
    </script>
    <script type="module" src="{{ asset('js/creador.js') }}"></script>
    <script type="module" src="{{ asset('js/creador-3d.js') }}"></script>
@endpush