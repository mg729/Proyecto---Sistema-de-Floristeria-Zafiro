@extends('layouts.app')

@section('content')
    <div class="container py-4">
        <h2 class="mb-3">Métodos de Pago</h2>
        <div id="alertaAgenda"></div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Slug</th>
                    <th>Requiere Comprobante</th>
                    <th>Activo</th>
                </tr>
                </thead>
                <tbody>
                @foreach($metodos as $metodo)
                    <tr>
                        <td>{{ $metodo->nombre }}</td>
                        <td>{{ $metodo->slug }}</td>
                        <td>{{ $metodo->requiere_comprobante ? 'Sí' : 'No' }}</td>
                        <td>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" {{ $metodo->activo ? 'checked' : '' }}
                                onchange="cambiarEstadoMetodo({{ $metodo->id }}, this.checked)">
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/agenda.js') }}"></script>
@endpush
