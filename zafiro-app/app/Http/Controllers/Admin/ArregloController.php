<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ArregloRequest;
use App\Models\Arreglo;
use App\Models\FormatoArreglo;
use App\Models\Ocasion;
use App\Models\Tamano;
use App\Models\VarianteArreglo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ArregloController extends Controller
{
    public function pantalla(): View
    {
        return view('admin.arreglos.index', [
            'formatos' => FormatoArreglo::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
            'ocasiones' => Ocasion::where('activo', true)->orderBy('orden')->orderBy('nombre')->get(['id', 'nombre']),
            'tamanos' => Tamano::where('activo', true)->orderBy('orden')->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $buscar = trim((string) $request->query('buscar'));

        $arreglos = Arreglo::query()
            ->with(['formato:id,nombre', 'ocasiones:id,nombre', 'imagenes' => fn ($q) => $q->orderBy('orden'), 'variantes.tamano:id,nombre'])
            ->when($buscar !== '', function ($consulta) use ($buscar) {
                $patron = '%'.addcslashes($buscar, '%_\\').'%';
                $consulta->where(fn ($q) => $q->where('nombre', 'like', $patron)->orWhere('descripcion', 'like', $patron));
            })
            ->when($request->filled('formato_id'), fn ($q) => $q->where('formato_arreglo_id', $request->query('formato_id')))
            ->when($request->filled('activo'), fn ($q) => $q->where('activo', $request->boolean('activo')))
            ->latest('id')
            ->paginate(10);

        return response()->json([
            'arreglos' => $arreglos->getCollection()->map(fn (Arreglo $arreglo) => $this->formato($arreglo)),
            'pagina' => $arreglos->currentPage(),
            'ultima_pagina' => $arreglos->lastPage(),
            'total' => $arreglos->total(),
        ]);
    }

    public function show(Arreglo $arreglo): JsonResponse
    {
        $arreglo->load(['formato:id,nombre', 'ocasiones:id,nombre', 'imagenes' => fn ($q) => $q->orderBy('orden'), 'variantes.tamano:id,nombre']);

        return response()->json($this->formato($arreglo));
    }

    public function store(ArregloRequest $request /* imagenes validadas via request */): JsonResponse
    {
        $arreglo = DB::transaction(function () use ($request) {
            $arreglo = Arreglo::create($this->datosArreglo($request));
            $arreglo->ocasiones()->sync($request->input('ocasiones', []));
            $this->guardarVariantes($arreglo, $request->validated('variantes'));
            $this->guardarImagenesNuevas($arreglo, $request);

            return $arreglo;
        });

        return response()->json([
            'mensaje' => 'Arreglo registrado.',
            'arreglo' => $this->formato($arreglo->load(['formato:id,nombre', 'ocasiones:id,nombre', 'imagenes' => fn ($q) => $q->orderBy('orden'), 'variantes.tamano:id,nombre'])),
        ], 201);
    }

    public function update(ArregloRequest $request, Arreglo $arreglo /* imagenes validadas via request */): JsonResponse
    {
        DB::transaction(function () use ($request, $arreglo) {
            $arreglo->update($this->datosArreglo($request, $arreglo->id));
            $arreglo->ocasiones()->sync($request->input('ocasiones', []));
            $this->guardarVariantes($arreglo, $request->validated('variantes'));
            $this->guardarImagenesNuevas($arreglo, $request);
        });

        return response()->json([
            'mensaje' => 'Arreglo actualizado.',
            'arreglo' => $this->formato($arreglo->fresh(['formato:id,nombre', 'ocasiones:id,nombre', 'imagenes' => fn ($q) => $q->orderBy('orden'), 'variantes.tamano:id,nombre'])),
        ]);
    }

    public function estado(Arreglo $arreglo): JsonResponse
    {
        $arreglo->update(['activo' => ! $arreglo->activo]);

        return response()->json([
            'mensaje' => $arreglo->activo ? 'Arreglo activado.' : 'Arreglo desactivado.',
            'arreglo' => $this->formato($arreglo->fresh(['formato:id,nombre', 'ocasiones:id,nombre', 'imagenes' => fn ($q) => $q->orderBy('orden'), 'variantes.tamano:id,nombre'])),
        ]);
    }

    private function datosArreglo(ArregloRequest $request, ?int $ignorarId = null): array
    {
        $nombre = $request->input('nombre');
        $slug = Str::slug($nombre);
        $base = $slug;
        $n = 2;
        while (Arreglo::where('slug', $slug)->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return [
            'formato_arreglo_id' => $request->input('formato_arreglo_id'),
            'nombre' => $nombre,
            'slug' => $slug,
            'descripcion' => $request->input('descripcion'),
            'descripcion_botanica' => $request->input('descripcion_botanica'),
            'cuidados' => $request->input('cuidados'),
            'destacado' => $request->boolean('destacado'),
            'activo' => $request->boolean('activo'),
        ];
    }

    private function guardarVariantes(Arreglo $arreglo, array $variantes): void
    {
        $idsConservados = [];

        foreach ($variantes as $variante) {
            $datos = [
                'arreglo_id' => $arreglo->id,
                'tamano_id' => $variante['tamano_id'],
                'sku' => strtoupper(trim($variante['sku'])),
                'precio' => $variante['precio'],
                'activo' => (bool) ($variante['activo'] ?? true),
            ];

            if (! empty($variante['id'])) {
                $existente = VarianteArreglo::where('id', $variante['id'])->where('arreglo_id', $arreglo->id)->first();
                if ($existente) {
                    $existente->update($datos);
                    $idsConservados[] = $existente->id;

                    continue;
                }
            }

            $idsConservados[] = VarianteArreglo::create($datos)->id;
        }

        $arreglo->variantes()->whereNotIn('id', $idsConservados)->update(['activo' => false]);
    }

    private function guardarImagenesNuevas(Arreglo $arreglo, ArregloRequest $request /* imagenes validadas via request */): void
    {
        if (! $request->hasFile('imagenes_nuevas')) {
            return;
        }

        File::ensureDirectoryExists(public_path('arreglos'));
        $orden = ((int) $arreglo->imagenes()->max('orden')) + 1;
        foreach ($request->file('imagenes_nuevas') as $archivo) {
            if (! $archivo) {
                continue;
            }
            $extension = strtolower($archivo->getClientOriginalExtension()) ?: 'jpg';
            $nombre = Str::slug($arreglo->nombre).'-'.$orden.'-'.Str::lower(Str::random(6)).'.'.$extension;
            $archivo->move(public_path('arreglos'), $nombre);
            $ruta = 'arreglos/'.$nombre;
            $arreglo->imagenes()->create([
                'ruta' => $ruta,
                'texto_alternativo' => Str::limit($arreglo->nombre.' - vista '.$orden, 150, ''),
                'orden' => $orden,
            ]);
            $orden++;
        }
    }

    private function formato(Arreglo $arreglo): array
    {
        $primera = $arreglo->imagenes->first();

        return [
            'id' => $arreglo->id,
            'nombre' => $arreglo->nombre,
            'slug' => $arreglo->slug,
            'descripcion' => $arreglo->descripcion,
            'descripcion_botanica' => $arreglo->descripcion_botanica,
            'cuidados' => $arreglo->cuidados,
            'formato_arreglo_id' => $arreglo->formato_arreglo_id,
            'formato' => $arreglo->formato ? ['id' => $arreglo->formato->id, 'nombre' => $arreglo->formato->nombre] : null,
            'ocasiones' => $arreglo->ocasiones->map(fn ($o) => ['id' => $o->id, 'nombre' => $o->nombre])->values(),
            'imagenes' => $arreglo->imagenes->map(fn ($img) => [
                'id' => $img->id,
                'ruta' => $img->ruta,
                'url' => asset($img->ruta),
                'texto_alternativo' => $img->texto_alternativo,
                'orden' => $img->orden,
            ])->values(),
            'imagen_principal' => $primera ? asset($primera->ruta) : null,
            'variantes' => $arreglo->variantes->map(fn ($v) => [
                'id' => $v->id,
                'tamano_id' => $v->tamano_id,
                'tamano' => $v->tamano?->nombre,
                'sku' => $v->sku,
                'precio' => (float) $v->precio,
                'activo' => (bool) $v->activo,
            ])->values(),
            'destacado' => (bool) $arreglo->destacado,
            'activo' => (bool) $arreglo->activo,
        ];
    }
}
