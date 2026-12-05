@extends('layouts.admin')

@section('title', 'Métodos de pago · Floristería Zafiro')
@section('titulo', 'Métodos de pago')
@section('subtitulo', 'Enciende o apaga lo que el cliente puede escoger en el checkout')

@section('content')
    <div id="alertaAgenda"></div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle zf-tabla-admin" id="tablaMetodos" data-url="{{ route('api.admin.metodos-pago.index') }}">
            <thead>
            <tr>
                <th>Método</th>
                <th>Identificador</th>
                <th>Pide comprobante</th>
                <th>Disponible</th>
            </tr>
            </thead>
            <tbody>
            <tr><td colspan="4" class="text-center text-muted">Cargando…</td></tr>
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/agenda.js') }}"></script>
@endpush
