@props([
    'id' => 'zfModal',
    'titulo' => '',
    'tamano' => 'modal-lg',
    'centrar' => true,
])

<div class="modal fade zf-modal" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Titulo" aria-hidden="true">
    <div class="modal-dialog {{ $tamano }} {{ $centrar ? 'modal-dialog-centered' : '' }}">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $id }}Titulo">{{ $titulo }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-4">
                {{ $slot }}
            </div>
            @isset($pie)
                <div class="modal-footer">
                    {{ $pie }}
                </div>
            @endisset
        </div>
    </div>
</div>
