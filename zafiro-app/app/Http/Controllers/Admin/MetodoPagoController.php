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

        $quedaOtroActivo = MetodoPago::where('activo', true)->where('id', '!=', $metodoPago->id)->exists();

        if (! $request->boolean('activo') && ! $quedaOtroActivo) {
            return response()->json([
                'message' => 'Debe quedar al menos un método de pago activo.',
                'errors' => ['activo' => ['Debe quedar al menos un método de pago activo.']],
            ], 422);
        }

        $metodoPago->update($datos);

        return response()->json(['mensaje' => 'Estado actualizado.', 'datos' => $metodoPago]);
    }
}
