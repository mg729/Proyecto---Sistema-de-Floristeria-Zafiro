<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PromocionRequest;
use App\Models\Arreglo;
use App\Models\Ocasion;
use App\Models\Promocion;
use App\Models\Tienda;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PromocionController extends Controller
{
    private array $relaciones = ['tienda:id,codigo', 'ocasion:id,nombre', 'arreglos:id,nombre'];

        public function index(Request $request)
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $estado = (string) $request->query('estado', '');

        $promociones = Promocion::with($this->relaciones)
            ->when($buscar !== '', function ($q) use ($buscar) {
                $like = '%' . mb_strtolower(addcslashes($buscar, '%_\\')) . '%';
                $q->where(fn ($q) => $q
                    ->whereRaw('LOWER(nombre) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(descripcion) LIKE ?', [$like])
                    ->orWhereHas('ocasion', fn ($o) => $o->whereRaw('LOWER(nombre) LIKE ?', [$like])));
            })
            ->when(in_array($estado, ['vigente', 'programado', 'vencido', 'inactivo'], true), fn ($q) => $q->estado($estado))
            ->orderByDesc('id')
            ->get();

        if ($request->wantsJson()) {
            return response()->json(['datos' => $promociones]);
        }

        $tiendas = Tienda::orderBy('codigo')->get();
        $ocasiones = Ocasion::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']);
        $arreglos = Arreglo::orderBy('nombre')->get(['id', 'nombre']);

        return view('admin.promociones.index', compact('promociones', 'tiendas', 'ocasiones', 'arreglos', 'buscar', 'estado'));
    }

    public function store(PromocionRequest $request)
    {
        $promocion = DB::transaction(function () use ($request) {
            $promocion = Promocion::create($request->safe()->except('arreglos'));
            $promocion->arreglos()->sync($request->input('arreglos', []));

            return $promocion;
        });

        return response()->json([
            'mensaje' => 'Promoción creada correctamente.',
            'datos' => $promocion->load($this->relaciones),
        ], 201);
    }

    public function update(PromocionRequest $request, Promocion $promocion)
    {
        DB::transaction(function () use ($request, $promocion) {
            $promocion->update($request->safe()->except('arreglos'));
            $promocion->arreglos()->sync($request->input('arreglos', []));
        });

        return response()->json([
            'mensaje' => 'Promoción actualizada correctamente.',
            'datos' => $promocion->load($this->relaciones),
        ]);
    }

    public function destroy(Promocion $promocion)
    {
        $promocion->update(['activo' => false]);

        return response()->json(['mensaje' => 'Promoción desactivada.', 'datos' => $promocion]);
    }
    public function vigentes()
    {
        $promociones = Promocion::vigentes()
            ->with(['tienda:id,codigo', 'ocasion:id,nombre', 'arreglos:id,nombre'])
            ->orderBy('fecha_fin')
            ->get();

        return response()->json(['datos' => $promociones]);
    }
}