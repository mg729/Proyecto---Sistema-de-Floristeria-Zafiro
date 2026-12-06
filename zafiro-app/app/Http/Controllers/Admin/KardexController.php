<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Insumo;
use App\Models\Tienda;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// I5 - Kardex: todos los movimientos de inventario (entradas, consumos y mermas), solo lectura
class KardexController extends Controller
{
    // web.php: la pantalla con las listas para los filtros
    public function pantalla()
    {
        return view('taller.kardex.index', [
            'tiendas' => Tienda::orderBy('nombre')->get(),
            'insumos' => Insumo::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    // api.php · GET /api/admin/kardex: movimientos más recientes primero, 25 por página
    public function index(Request $request)
    {
        $movimientos = DB::table('movimientos_inventario as m')
            ->join('lotes_insumo as l', 'l.id', '=', 'm.lote_insumo_id')
            ->join('insumos as i', 'i.id', '=', 'l.insumo_id')
            ->join('tiendas as t', 't.id', '=', 'l.tienda_id')
            ->leftJoin('unidades_medida as u', 'u.id', '=', 'i.unidad_medida_id')
            ->leftJoin('empleados as e', 'e.id', '=', 'm.empleado_id')
            ->leftJoin('users as ue', 'ue.id', '=', 'e.user_id')   // el nombre del empleado está en users
            ->when($request->filled('tienda_id'), fn ($q) => $q->where('l.tienda_id', $request->integer('tienda_id')))
            ->when($request->filled('insumo_id'), fn ($q) => $q->where('l.insumo_id', $request->integer('insumo_id')))
            ->when($request->filled('tipo'), fn ($q) => $q->where('m.tipo', $request->input('tipo')))
            // Buscar por insumo, SKU, código de lote, motivo (ej. "PED-TGU01" o "Merma") o empleado
            ->when($request->filled('buscar'), function ($q) use ($request) {
                $buscar = '%' . trim($request->input('buscar')) . '%';
                $q->where(function ($q) use ($buscar) {
                    $q->where('i.nombre', 'like', $buscar)
                        ->orWhere('i.sku', 'like', $buscar)
                        ->orWhere('l.codigo_lote', 'like', $buscar)
                        ->orWhere('m.motivo', 'like', $buscar)
                        ->orWhere('ue.nombre', 'like', $buscar)
                        ->orWhere('ue.apellido', 'like', $buscar);
                });
            })
            ->orderByDesc('m.created_at')
            ->orderByDesc('m.id')
            ->select([
                'm.id', 'm.tipo', 'm.cantidad', 'm.motivo', 'm.created_at',
                'l.codigo_lote', 'i.nombre as insumo', 'u.abreviatura as unidad', 't.codigo as tienda',
                DB::raw("CONCAT_WS(' ', ue.nombre, ue.apellido) as empleado"),
            ])
            ->paginate(25);

        return response()->json($movimientos);   // trae data, current_page, last_page…
    }
}
