@extends('taller.layout-temporal')

@section('titulo', 'Crea tu arreglo')

@section('contenido')
<style>
    .cr-app {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(340px, 420px);
        gap: 16px;
        height: calc(100vh - 150px);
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
    .cr-casillas { display: flex; gap: 3px; }
    .cr-casillas i { flex: 1; height: 8px; border-radius: 3px; background: #ECE7E8; }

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
    .cr-acciones { display: flex; flex-wrap: wrap; gap: 6px; }
    .cr-ticket { padding: 16px 22px 18px; border-top: 2px dashed var(--zf-rosa-suave); display: flex; flex-direction: column; gap: 12px; }
    .cr-ticket summary { cursor: pointer; font-size: 13px; }
    .cr-lineas { list-style: none; margin: 10px 0 0; padding: 0; display: flex; flex-direction: column; gap: 5px; max-height: 170px; overflow: auto; font-size: 13.5px; }
    .cr-lineas li { display: flex; justify-content: space-between; gap: 12px; }
    .cr-lineas li span:last-child { white-space: nowrap; }
    .cr-total { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; }
    .cr-total span { font-weight: 700; }
    .cr-total strong { font-family: 'Fraunces', serif; font-size: 30px; font-weight: 600; }
    .cr-modal-foto {
        height: 240px; margin-bottom: 12px; border-radius: 12px;
        background: radial-gradient(110% 85% at 50% 32%, #fbfcf8, #d9e1d6);
    }
    .cr-modal-foto img { width: 100%; height: 100%; object-fit: contain; }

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

<div class="cr-app">
    <section class="cr-escena" id="crEscena" aria-label="Vista 3D del arreglo">
        <canvas id="crCanvas" role="img" aria-label="Modelo 3D del arreglo. Arrastra para girarlo y usa la rueda para acercarte."></canvas>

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

    <aside class="card cr-panel" aria-label="Tu diseño">
        <div class="cr-panel-scroll">
            <header>
                <h1 class="mb-1">Crea tu arreglo</h1>
                <p class="mb-0">Elige la base, las flores, el follaje y los complementos. El modelo 3D y el total cambian al instante.</p>
            </header>

            <section class="cr-paso" aria-labelledby="crTituloBase">
                <div class="cr-paso-h"><span class="cr-num">1</span><h2 id="crTituloBase">Base</h2></div>
                <div class="cr-bases" id="crBases" role="radiogroup" aria-labelledby="crTituloBase"></div>
            </section>

            <section class="cr-paso" aria-labelledby="crTituloFlores">
                <div class="cr-paso-h"><span class="cr-num">2</span><h2 id="crTituloFlores">Flores</h2></div>
                <div class="cr-medidor" id="crMedidor">
                    <div class="cr-medidor-top"><span id="crMedidorTexto">Capacidad de la base</span><b id="crMedidorCuenta">0 / 0 tallos</b></div>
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
        </div>

        <footer class="cr-ticket">
            <details>
                <summary id="crDesglose">Ver desglose</summary>
                <ul class="cr-lineas" id="crLineas"></ul>
            </details>
            <div class="cr-total"><span>Total</span><strong id="crTotal" aria-live="polite">L 0.00</strong></div>
            <button type="button" class="btn btn-primary w-100" id="crResumen">
                <i class="bi bi-check2"></i> Ver resumen
            </button>
        </footer>
    </aside>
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
                <p class="small mb-2" id="crModalMeta"></p>
                <ul class="cr-lineas" id="crModalLineas"></ul>
                <div class="cr-total mt-3"><span>Total</span><strong id="crModalTotal"></strong></div>
                <p class="small mt-2 mb-0">El total no incluye envío ni ISV. Guardar el diseño y pedirlo llega en el siguiente avance.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Seguir diseñando</button>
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