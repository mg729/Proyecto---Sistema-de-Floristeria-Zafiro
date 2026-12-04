<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CuponRequest;
use App\Models\Cupon;
use App\Models\Tienda;
use Illuminate\Http\Request;

class CuponController extends Controller
{
    public function index(Request $request)
    {
        
        $cupones = Cupon::orderByDesc('id')->paginate(10);

        if ($request->wantsJson()) {
            return response()->json(['datos' => $cupones]);
        }

        $tiendas = Tienda::orderBy('codigo')->get();

        return view('admin.cupones.index', compact('cupones', 'tiendas'));
    }

    public function store(CuponRequest $request)
    {
        $cupon = Cupon::create($request->validated());

        return response()->json(['mensaje' => 'Cupón creado correctamente.', 'datos' => $cupon], 201);
    }

    public function update(CuponRequest $request, Cupon $cupon)
    {
        $cupon->update($request->validated());

        return response()->json(['mensaje' => 'Cupón actualizado correctamente.', 'datos' => $cupon]);
    }

    public function destroy(Cupon $cupon)
    {
        $cupon->update(['activo' => false]);

        return response()->json(['mensaje' => 'Cupón desactivado.', 'datos' => $cupon]);
    }
}