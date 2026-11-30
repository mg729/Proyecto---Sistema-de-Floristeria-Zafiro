@props([
    'cabeceras' => [],
    'titulo' => null,
])

<div {{ $attributes->merge(['class' => 'card border-0 shadow-sm']) }}>
    @if ($titulo)
        <div class="card-header bg-white border-0 pt-3 px-4">
            <h2 class="h5 mb-0">{{ $titulo }}</h2>
        </div>
    @endif
    <div class="table-responsive">
        <table class="zf-tabla-admin">
            @if (count($cabeceras) > 0)
                <thead>
                    <tr>
                        @foreach ($cabeceras as $cabecera)
                            <th scope="col">{{ $cabecera }}</th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    </div>
    @isset($pie)
        <div class="card-footer bg-white border-0 px-4 py-3">
            {{ $pie }}
        </div>
    @endisset
</div>
