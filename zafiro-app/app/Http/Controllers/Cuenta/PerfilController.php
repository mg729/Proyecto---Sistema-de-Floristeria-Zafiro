<?php

namespace App\Http\Controllers\Cuenta;

use App\Http\Controllers\Controller;
use App\Http\Requests\PerfilRequest;
use App\Models\Zona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PerfilController extends Controller
{
    public function show(Request $request): View
    {
        $zonas = Zona::with('municipio:id,nombre')
            ->where('activo', true)
            ->whereHas('tarifas', fn ($tarifa) => $tarifa->where('activo', true))
            ->orderBy('nombre')
            ->get()
            ->sortBy('municipio.nombre');

        return view('cuenta.perfil', [
            'usuario' => $request->user(),
            'cliente' => $request->user()->cliente,
            'zonas' => $zonas,
        ]);
    }

    public function update(PerfilRequest $request): JsonResponse
    {
        $usuario = $request->user();

        DB::transaction(function () use ($request, $usuario) {
            $usuario->update($request->only(['nombre', 'apellido', 'telefono']));

            $usuario->cliente->update([
                'rtn' => $request->rtn,
                'nombre_facturacion' => $request->rtn ? $request->nombre_facturacion : null,
                'fecha_nacimiento' => $request->fecha_nacimiento,
            ]);
        });

        return response()->json(['mensaje' => 'Tus datos se guardaron.']);
    }
}