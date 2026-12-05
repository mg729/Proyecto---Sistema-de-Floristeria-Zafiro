<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\InsumoRequest;
use App\Models\CategoriaInsumo;
use App\Models\DetalleBase;
use App\Models\DetalleFlor;
use App\Models\FormatoArreglo;
use App\Models\Insumo;
use App\Models\InventarioTienda;
use App\Models\Tienda;
use App\Models\UnidadMedida;
use App\Services\AlmacenamientoSeguroService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InsumoController extends Controller
{
    private const CAMPOS_INSUMO = [
        'sku', 'nombre', 'categoria_insumo_id', 'unidad_medida_id', 'descripcion', 'color_nombre',
        'color_hex', 'precio_componente', 'max_por_diseno', 'visible_en_creador', 'activo',
    ];

    private const CAMPOS_BASE = [
        'formato_arreglo_id', 'material', 'capacidad_min_tallos', 'capacidad_max_tallos',
        'diametro_apertura_cm', 'altura_cm', 'cargo_armado',
    ];

    private const CAMPOS_FLOR = ['nombre_cientifico', 'origen', 'vida_florero_dias', 'temporada', 'cuidados'];

    // web.php: la pantalla, con los <select> llenos desde la base
    public function pantalla()
    {
        return view('taller.insumos.index', [
                'categorias' => CategoriaInsumo::orderBy('orden')->get(),
                'unidades' => UnidadMedida::orderBy('nombre')->get(),
                'formatos' => FormatoArreglo::orderBy('nombre')->get(),
        ]);
    }

    // api.php: la lista filtrada y paginada en JSON que pinta insumos.js
    public function index(Request $request)
    {
        $consulta = Insumo::with(['categoria', 'unidadMedida', 'detalleBase', 'detalleFlor'])->orderBy('nombre');

        // Eloquent manda el texto como parámetro, así que no hay riesgo de inyección SQL
        if ($request->filled('buscar')) {
            $buscar = $request->input('buscar');
            $consulta->where(function ($q) use ($buscar) {
                $q->where('nombre', 'like', "%{$buscar}%")->orWhere('sku', 'like', "%{$buscar}%");
            });
        }

        if ($request->filled('categoria')) {
            $consulta->where('categoria_insumo_id', $request->integer('categoria'));
        }

        if ($request->filled('activo')) {
            $consulta->where('activo', $request->boolean('activo'));
        }

        $pagina = $consulta->paginate(15);

        return response()->json([
            'datos' => $pagina->items(),
            'pagina' => $pagina->currentPage(),
            'ultima' => $pagina->lastPage(),
            'total' => $pagina->total(),
        ]);
    }

    public function store(InsumoRequest $request, AlmacenamientoSeguroService $almacenamiento)
    {
        $datos = $request->safe()->only(self::CAMPOS_INSUMO);

        // La foto pasa por los 4 candados antes de guardar nada
        if ($request->hasFile('imagen')) {
            $datos['imagen'] = $almacenamiento->guardarImagen($request->file('imagen'), 'insumos');
        }

        $insumo = DB::transaction(function () use ($datos, $request) {
            $insumo = Insumo::create($datos);
            $this->guardarDetalles($insumo, $request);

            // El insumo nuevo aparece en el inventario de cada tienda con existencia 0
            foreach (Tienda::all() as $tienda) {
                InventarioTienda::firstOrCreate(
                    ['tienda_id' => $tienda->id, 'insumo_id' => $insumo->id],
                    ['stock_actual' => 0, 'stock_minimo' => 0]
                );
            }

            return $insumo;
        });

        return response()->json(['mensaje' => 'Insumo creado.', 'datos' => $this->cargar($insumo)], 201);
    }

    public function update(InsumoRequest $request, Insumo $insumo, AlmacenamientoSeguroService $almacenamiento)
    {
        $datos = $request->safe()->only(self::CAMPOS_INSUMO);
        $imagenAnterior = $insumo->imagen;

        if ($request->hasFile('imagen')) {
            $datos['imagen'] = $almacenamiento->guardarImagen($request->file('imagen'), 'insumos');
        }

        DB::transaction(function () use ($insumo, $datos, $request) {
            $insumo->update($datos);
            $this->guardarDetalles($insumo, $request);
        });

        // Si se subió una foto nueva, se borra la anterior
        if (isset($datos['imagen'])) {
            $almacenamiento->eliminar($imagenAnterior);
        }

        return response()->json(['mensaje' => 'Insumo actualizado.', 'datos' => $this->cargar($insumo)]);
    }

    // No se borra: recetas, diseños y lotes lo usan. Se desactiva.
    public function destroy(Insumo $insumo)
    {
        $insumo->update(['activo' => false]);

        return response()->json(['mensaje' => 'Insumo desactivado.', 'datos' => $this->cargar($insumo)]);
    }

    // Según la categoría se guarda detalles_base o detalles_flor, y se quita el que ya no aplica
    private function guardarDetalles(Insumo $insumo, InsumoRequest $request): void
    {
        $slug = $request->slugCategoria();

        if ($slug === 'bases') {
            DetalleBase::updateOrCreate(['insumo_id' => $insumo->id], $request->safe()->only(self::CAMPOS_BASE));
        } else {
            DetalleBase::where('insumo_id', $insumo->id)->delete();
        }

        if (in_array($slug, ['flores', 'follajes'], true)) {
            DetalleFlor::updateOrCreate(['insumo_id' => $insumo->id], $request->safe()->only(self::CAMPOS_FLOR));
        } else {
            DetalleFlor::where('insumo_id', $insumo->id)->delete();
        }
    }

    // El insumo con lo que necesita la tabla y el modal
    private function cargar(Insumo $insumo): Insumo
    {
        return $insumo->fresh(['categoria', 'unidadMedida', 'detalleBase', 'detalleFlor']);
    }
}
