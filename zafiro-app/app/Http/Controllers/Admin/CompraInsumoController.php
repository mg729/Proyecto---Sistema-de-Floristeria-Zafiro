<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompraInsumoRequest;
use App\Models\CompraInsumo;
use App\Models\Insumo;
use App\Models\Proveedor;
use App\Models\Tienda;
use App\Services\InventarioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// I5 - Compras de insumos: registrar (borrador), recibir (crea lotes) y anular
class CompraInsumoController extends Controller
{
    // web.php: la pantalla con las listas para el formulario
    public function pantalla()
    {
        return view('taller.compras.index', [
            'tiendas' => Tienda::orderBy('nombre')->get(),
            'proveedores' => Proveedor::where('activo', true)->orderBy('nombre')->get(),
            'insumos' => Insumo::with('unidadMedida')->orderBy('nombre')->get(),
            // Último costo pagado por insumo, para sugerirlo en el formulario
            'ultimosCostos' => DB::table('detalle_compras')
                ->whereIn('id', DB::table('detalle_compras')->selectRaw('MAX(id)')->groupBy('insumo_id'))
                ->pluck('costo_unitario', 'insumo_id'),
        ]);
    }

    // api.php · GET /api/admin/compras: las últimas 50 compras, con filtros opcionales
    public function index(Request $request)
    {
        $compras = CompraInsumo::with(['tienda', 'proveedor', 'detalles.insumo.unidadMedida'])
            ->when($request->filled('tienda_id'), fn ($q) => $q->where('tienda_id', $request->integer('tienda_id')))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->input('estado')))
            // Buscar por # de compra, n.º de factura, proveedor o insumo comprado
            ->when($request->filled('buscar'), function ($q) use ($request) {
                $texto = trim($request->input('buscar'));
                $buscar = '%' . $texto . '%';
                $q->where(function ($q) use ($texto, $buscar) {
                    $q->where('numero_documento', 'like', $buscar)
                        ->orWhereHas('proveedor', fn ($p) => $p->where('nombre', 'like', $buscar))
                        ->orWhereHas('detalles.insumo', fn ($i) => $i->where('nombre', 'like', $buscar)->orWhere('sku', 'like', $buscar));
                    if (ctype_digit(ltrim($texto, '#'))) {
                        $q->orWhere('id', (int) ltrim($texto, '#'));
                    }
                });
            })
            ->latest('id')
            ->take(50)
            ->get();

        return response()->json(['datos' => $compras]);
    }

    // api.php · POST /api/admin/compras: guarda la compra en borrador (todavía no toca el inventario)
    public function store(CompraInsumoRequest $request)
    {
        $empleadoId = $request->user()->empleado?->id;
        if (! $empleadoId) {
            return response()->json(['mensaje' => 'Su usuario no está registrado como empleado.'], 403);
        }

        $datos = $request->validated();

        $compra = DB::transaction(function () use ($datos, $empleadoId) {
            $subtotal = round(collect($datos['lineas'])->sum(fn ($l) => $l['cantidad'] * $l['costo_unitario']), 2);
            $isv = round($subtotal * 0.15, 2);   // ISV 15 %, igual que en el seeder de compras

            $compra = CompraInsumo::create([
                'tienda_id' => $datos['tienda_id'],
                'proveedor_id' => $datos['proveedor_id'],
                'empleado_id' => $empleadoId,
                'numero_documento' => $datos['numero_documento'] ?? null,
                'fecha_compra' => $datos['fecha_compra'],
                'subtotal' => $subtotal,
                'isv' => $isv,
                'total' => $subtotal + $isv,
                'estado' => 'borrador',
                'observaciones' => $datos['observaciones'] ?? null,
            ]);

            $compra->detalles()->createMany($datos['lineas']);

            return $compra;
        });

        return response()->json(['mensaje' => 'Compra registrada. Recíbala cuando llegue la mercadería.', 'datos' => $compra], 201);
    }

    // api.php · PATCH /api/admin/compras/{compra}/estado: recibida (crea lotes + kardex) o anulada
    public function cambiarEstado(Request $request, CompraInsumo $compra, InventarioService $inventario)
    {
        $datos = $request->validate(['estado' => ['required', 'in:recibida,anulada']], ['in' => 'Estado no válido.']);

        if ($compra->estado !== 'borrador') {
            return response()->json(['mensaje' => 'Solo se puede cambiar una compra que está por recibir.'], 409);
        }

        if ($datos['estado'] === 'anulada') {
            $compra->update(['estado' => 'anulada']);

            return response()->json(['mensaje' => 'Compra anulada.']);
        }

        $empleadoId = $request->user()->empleado?->id;
        if (! $empleadoId) {
            return response()->json(['mensaje' => 'Su usuario no está registrado como empleado.'], 403);
        }

        $inventario->recibirCompra($compra, $empleadoId);

        return response()->json(['mensaje' => 'Compra recibida: se crearon los lotes y subió el inventario.']);
    }
}
