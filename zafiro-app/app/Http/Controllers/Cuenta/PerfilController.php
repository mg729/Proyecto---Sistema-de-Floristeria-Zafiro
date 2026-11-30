<?php

namespace App\Http\Controllers\Cuenta;

use App\Http\Controllers\Controller;
use App\Http\Requests\PerfilRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PerfilController extends Controller
{
    public function index(Request $request): View
    {
        $zonas = DB::table('zonas')
            ->join('municipios', 'municipios.id', '=', 'zonas.municipio_id')
            ->where('zonas.activo', true)
            ->whereIn('zonas.id', DB::table('tarifas_envio')->where('activo', true)->select('zona_id'))
            ->orderBy('municipios.nombre')
            ->orderBy('zonas.nombre')
            ->get(['zonas.id', 'zonas.nombre', 'municipios.nombre as municipio']);

        return view('cuenta.perfil', [
            'usuario' => $request->user(),
            'cliente' => $request->user()->cliente,
            'zonas' => $zonas,
        ]);
    }

    public function actualizar(PerfilRequest $request): JsonResponse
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