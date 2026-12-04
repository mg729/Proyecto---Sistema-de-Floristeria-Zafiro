@extends('taller.layout-temporal')

@section('titulo', 'Mis entregas')

@section('contenido')
@php
    // Datos de ejemplo. En el Avance 3 vienen de las entregas de pedidos Pagados o En ruta.
    $entregas = [
        ['pedido' => 'PED-000098', 'estado' => 'Pagado', 'destinatario' => 'María Hernández', 'telefono' => '9999-0000', 'direccion' => 'Col. Palmira, casa 12', 'zona' => 'Palmira', 'turno' => 'Tarde', 'descripcion' => 'Ramo Rosas Rojas Premium', 'sorpresa' => true],
        ['pedido' => 'PED-000095', 'estado' => 'En ruta', 'destinatario' => 'Carlos Reyes', 'telefono' => '8888-1111', 'direccion' => 'Res. Las Uvas, bloque C', 'zona' => 'Las Uvas', 'turno' => 'Tarde', 'descripcion' => 'Caja Girasoles Estándar', 'sorpresa' => false],
    ];
@endphp

<div class="zf-titulo">
    <div>
        <h1>Mis entregas de hoy</h1>
        <p>Pedidos pagados listos para salir y los que ya van en ruta.</p>
    </div>
</div>

<div class="row g-3">
    @foreach ($entregas as $entrega)
        <div class="col-12 col-md-6 col-xl-4">
            <article class="zf-tarjeta h-100 d-flex flex-column mb-0">
                <div class="d-flex gap-2 align-items-center">
                    <div class="zf-foto">Foto</div>
                    <div>
                        <h3>{{ $entrega['pedido'] }}</h3>
                        <p>{{ $entrega['destinatario'] }}</p>
                    </div>
                </div>

                <div>
                    <span class="zf-chip">Turno {{ $entrega['turno'] }}</span>
                    <span class="zf-chip {{ $entrega['estado'] === 'En ruta' ? 'zf-chip-amarillo' : 'zf-chip-verde' }}">{{ $entrega['estado'] }}</span>
                    @if ($entrega['sorpresa'])
                        <span class="zf-chip zf-chip-rojo"><i class="bi bi-gift"></i> Sorpresa</span>
                    @endif
                </div>

                <p class="zf-descripcion">{{ $entrega['descripcion'] }}</p>
                <p class="small"><i class="bi bi-geo-alt"></i> {{ $entrega['direccion'] }} ({{ $entrega['zona'] }})</p>
                <p class="small"><i class="bi bi-telephone"></i> {{ $entrega['telefono'] }}</p>

                <div class="mt-auto pt-2">
                    @if ($entrega['estado'] === 'Pagado')
                        <button class="btn btn-primary w-100"><i class="bi bi-truck"></i> Salir a ruta</button>
                    @else
                        <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#modalEntrega">
                            <i class="bi bi-camera"></i> Marcar entregado
                        </button>
                    @endif
                </div>
            </article>
        </div>
    @endforeach
</div>

{{-- Modal de evidencia. En el Avance 3 la foto pasa por el servicio de los 4 candados. --}}
<div class="modal fade" id="modalEntrega" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" enctype="multipart/form-data">
            <div class="modal-header">
                <h2 class="modal-title h5">Confirmar entrega</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="recibidoPor">Recibido por</label>
                    <input type="text" id="recibidoPor" name="recibido_por" class="form-control" maxlength="120" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="fotoEvidencia">Foto de evidencia</label>
                    <input type="file" id="fotoEvidencia" name="foto_evidencia" class="form-control" accept="image/jpeg,image/png,image/webp" capture="environment" required>
                </div>
                <div>
                    <label class="form-label" for="observaciones">Observaciones</label>
                    <input type="text" id="observaciones" name="observaciones" class="form-control" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-suave" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Confirmar entrega</button>
            </div>
        </form>
    </div>
</div>
@endsection
