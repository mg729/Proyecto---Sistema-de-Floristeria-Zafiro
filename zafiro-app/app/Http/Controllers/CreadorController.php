<?php

namespace App\Http\Controllers;

use App\Http\Requests\DisenoPersonalizadoRequest;
use App\Models\Arreglo;
use App\Models\DisenoPersonalizado;
use App\Models\Insumo;
use App\Models\PlantillaTarjeta;
use App\Models\Tienda;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreadorController extends Controller
{
    public function catalogo()
    {
        $insumos = Insumo::query()
            ->where('activo', true)
            ->where('visible_en_creador', true)
            ->whereHas('categoria', fn ($q) => $q->whereBetween('paso_creador', [1, 4]))
            ->with([
                'categoria:id,nombre,slug,paso_creador',
                'modelo3d:id,nombre,tipo_geometria,clave_procedural,archivo,escala,altura_cm,activo',
                'detalleBase.formatoArreglo:id,nombre,slug',
            ])
            ->orderBy('nombre')
            ->get()
            ->map(fn (Insumo $insumo) => [
                'id' => $insumo->id,
                'sku' => $insumo->sku,
                'nombre' => $insumo->nombre,
                'descripcion' => $insumo->descripcion,
                'color_nombre' => $insumo->color_nombre,
                'color_hex' => $insumo->color_hex,
                'precio' => (float) $insumo->precio_componente,
                'max_por_diseno' => $insumo->max_por_diseno,
                'imagen' => $insumo->imagen ? Storage::disk('public')->url($insumo->imagen) : null,
                'paso' => $insumo->categoria->paso_creador,
                'categoria' => $insumo->categoria->slug,
                'modelo' => $insumo->modelo3d ? [
                    'id' => $insumo->modelo3d->id,
                    'nombre' => $insumo->modelo3d->nombre,
                    'tipo_geometria' => $insumo->modelo3d->tipo_geometria,
                    'clave_procedural' => $insumo->modelo3d->clave_procedural,
                    'archivo' => $insumo->modelo3d->archivo ? Storage::disk('public')->url($insumo->modelo3d->archivo) : null,
                    'escala' => (float) $insumo->modelo3d->escala,
                    'altura_cm' => $insumo->modelo3d->altura_cm !== null ? (float) $insumo->modelo3d->altura_cm : null,
                    'activo' => (bool) $insumo->modelo3d->activo,
                ] : null,
                // Solo las bases tienen detalles_base
                'detalle_base' => $insumo->detalleBase ? [
                    'formato' => $insumo->detalleBase->formatoArreglo?->slug,
                    'formato_nombre' => $insumo->detalleBase->formatoArreglo?->nombre,
                    'material' => $insumo->detalleBase->material,
                    'capacidad_min_tallos' => $insumo->detalleBase->capacidad_min_tallos,
                    'capacidad_max_tallos' => $insumo->detalleBase->capacidad_max_tallos,
                    'diametro_apertura_cm' => (float) $insumo->detalleBase->diametro_apertura_cm,
                    'altura_cm' => (float) $insumo->detalleBase->altura_cm,
                ] : null,
            ]);

        return response()->json(['datos' => [
            'bases' => $insumos->where('paso', 1)->values(),     
            'flores' => $insumos->where('paso', 2)->values(),        
            'follajes' => $insumos->where('paso', 3)->values(),      
            'complementos' => $insumos->where('paso', 4)->values(),  
            'plantillas' => $this->plantillas(),
            'sugeridos' => $this->sugeridos($insumos),
            'tiendas' => Tienda::where('activo', true)->orderBy('id')->get(['id', 'nombre']),
        ]]);
    }

    // POST /api/creador/disenos (cliente): guarda el diseño en disenos_personalizados y diseno_componentes.
    // El precio no se recibe del navegador: se cobra lo que diga la BD (base + cantidad x precio de cada componente).
    public function guardar(DisenoPersonalizadoRequest $request)
    {
        $d = $request->validated();
        $cliente = $request->user()->cliente;

        $baseId = (int) $d['base_id'];
        $tallos = collect($d['tallos'])->map(fn ($id) => (int) $id)->values();
        $complementos = collect($d['complementos'] ?? [])->mapWithKeys(fn ($n, $id) => [(int) $id => (int) $n]);

        $insumos = Insumo::query()
            ->whereIn('id', $tallos->merge($complementos->keys())->push($baseId)->unique())
            ->where('activo', true)
            ->where('visible_en_creador', true)
            ->with('categoria:id,paso_creador')
            ->get()
            ->keyBy('id');
        $paso = fn (int $id) => $insumos->has($id) ? (int) $insumos[$id]->categoria?->paso_creador : null;

        $errores = [];
        if ($paso($baseId) !== 1) {
            $errores['base_id'] = 'La base elegida ya no está disponible.';
        }
        if ($tallos->contains(fn ($id) => ! in_array($paso($id), [2, 3], true))) {
            $errores['tallos'] = 'Una de las flores o follajes ya no está disponible.';
        }
        foreach ($complementos as $id => $n) {
            if ($paso($id) !== 4) {
                $errores['complementos'] = 'Uno de los complementos ya no está disponible.';
                break;
            }
            $max = $insumos[$id]->max_por_diseno;
            if ($max !== null && $n > $max) {
                $errores['complementos'] = "Máximo {$max} de {$insumos[$id]->nombre} por diseño.";
                break;
            }
        }
        if ($errores) {
            throw ValidationException::withMessages($errores);
        }

        // Cantidad de cada insumo: tallos contados por tipo + complementos
        $componentes = $tallos->countBy()
            ->map(fn ($n, $id) => ['insumo_id' => (int) $id, 'cantidad' => $n])
            ->values()
            ->merge($complementos->map(fn ($n, $id) => ['insumo_id' => $id, 'cantidad' => $n])->values());

        $tarjeta = $d['tarjeta'];
        $plantilla = ! empty($tarjeta['activa']) && ! empty($tarjeta['plantilla_id'])
            ? PlantillaTarjeta::find($tarjeta['plantilla_id'])
            : null;

        $uuid = (string) Str::uuid();
        $foto = $request->file('imagen');
        $ruta = $foto->storeAs('disenos', $uuid . '.' . ($foto->extension() ?: 'jpg'), 'public');

        try {
            $diseno = DB::transaction(function () use ($d, $cliente, $uuid, $baseId, $tallos, $componentes, $plantilla, $tarjeta, $ruta) {
                $diseno = DisenoPersonalizado::create(array_filter([
                    'uuid' => $uuid,
                    'cliente_id' => $cliente->id,
                    'tienda_id' => (int) $d['tienda_id'],
                    'base_insumo_id' => $baseId,
                    'ocasion_id' => $plantilla?->ocasion_id,
                    'nombre' => trim((string) ($d['nombre'] ?? '')) ?: null,
                    'configuracion_3d' => [
                        'version' => 1,
                        'base_insumo_id' => $baseId,
                        'componentes' => $componentes->all(),
                        'tallos' => $tallos->all(),
                        'liston' => $d['liston'],
                        'tarjeta' => [
                            'activa' => (bool) $tarjeta['activa'],
                            'plantilla_tarjeta_id' => $plantilla?->id,
                            'para' => $tarjeta['para'] ?? null,
                            'mensaje' => $tarjeta['mensaje'] ?? null,
                            'firma' => $tarjeta['firma'] ?? null,
                        ],
                        'camara' => $d['camara'] ?? null,
                    ],
                    'imagen_previa' => $ruta,
                ], fn ($v) => $v !== null));

                $diseno->componentes()->createMany($componentes->all());

                return $diseno;
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($ruta);
            throw $e;
        }

        $diseno->refresh()->load('base:id,precio_componente', 'componentes.insumo:id,precio_componente');
        $precio = (float) $diseno->base->precio_componente
            + $diseno->componentes->sum(fn ($c) => (float) $c->cantidad * (float) $c->insumo->precio_componente);

        return response()->json([
            'mensaje' => 'Tu diseño quedó guardado.',
            'datos' => [
                'id' => $diseno->id,
                'uuid' => $diseno->uuid,
                'nombre' => $diseno->nombre,
                'tienda_id' => $diseno->tienda_id,
                'imagen' => Storage::disk('public')->url($ruta),
                'precio' => round($precio, 2),
            ],
        ], 201);
    }
    private function plantillas(): Collection
    {
        return PlantillaTarjeta::query()
            ->where('activo', true)
            ->with('ocasion:id,nombre')
            ->orderBy('nombre')
            ->get()
            ->map(fn (PlantillaTarjeta $plantilla) => [
                'id' => $plantilla->id,
                'nombre' => $plantilla->nombre,
                'ocasion' => $plantilla->ocasion?->nombre,
                'fuente' => $plantilla->fuente,
                'color_texto' => $plantilla->color_texto,
                'imagen_fondo' => $plantilla->imagen_fondo ? Storage::disk('public')->url($plantilla->imagen_fondo) : null,
            ])
            ->values();
    }
    private function sugeridos(Collection $insumos): Collection
    {
        $pasoPorInsumo = $insumos->pluck('paso', 'id');

        return Arreglo::query()
            ->where('activo', true)
            ->with(['variantes' => fn ($q) => $q->where('activo', true)->with([
                'tamano:id,nombre,orden',
                'recetaItems:id,variante_arreglo_id,insumo_id,cantidad',
            ])])
            ->orderByDesc('destacado')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'destacado'])
            ->flatMap(fn (Arreglo $arreglo) => $arreglo->variantes
                ->sortBy(fn ($variante) => $variante->tamano?->orden ?? 0)
                ->map(function ($variante) use ($arreglo, $pasoPorInsumo) {
                    $items = $variante->recetaItems
                        ->filter(fn ($item) => $pasoPorInsumo->has($item->insumo_id))
                        ->map(fn ($item) => [
                            'id' => $item->insumo_id,
                            'paso' => $pasoPorInsumo[$item->insumo_id],
                            'cantidad' => max(1, (int) round((float) $item->cantidad)),
                        ])
                        ->values();

                    return [
                        'nombre' => $arreglo->nombre,
                        'tamano' => $variante->tamano?->nombre,
                        'base_id' => $items->firstWhere('paso', 1)['id'] ?? null,
                        'items' => $items->where('paso', '>', 1)->values(),
                    ];
                }))
            ->filter(fn ($sugerido) => $sugerido['items']->isNotEmpty())
            ->values();
    }
}
