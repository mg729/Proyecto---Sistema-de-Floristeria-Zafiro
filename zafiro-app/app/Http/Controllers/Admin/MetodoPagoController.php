<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MetodoPago;
use Illuminate\Http\Request;

class MetodoPagoController extends Controller
{
    public function pantalla()
    {
        return view('admin.metodos-pago.index');
    }

    public function index()
    {
        return response()->json(['datos' => MetodoPago::orderBy('nombre')->get()]);
    }

    public function update(Request $request, MetodoPago $metodoPago)
    {
        $datos = $request->validate([
            'activo' => ['required', 'boolean'],
        ]);

        $metodoPago->update($datos);

        return response()->json(['mensaje' => 'Estado actualizado.', 'datos' => $metodoPago]);
    }
}
