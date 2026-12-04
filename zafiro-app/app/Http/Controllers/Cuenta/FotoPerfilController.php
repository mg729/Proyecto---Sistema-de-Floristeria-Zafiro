<?php

namespace App\Http\Controllers\Cuenta;

use App\Http\Controllers\Controller;
use App\Http\Requests\FotoPerfilRequest;
use App\Services\AlmacenamientoSeguroService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FotoPerfilController extends Controller
{
    public function update(FotoPerfilRequest $request, AlmacenamientoSeguroService $almacenamiento): JsonResponse
    {
        $usuario = $request->user();
        $fotoAnterior = $usuario->foto_perfil;

        $ruta = $almacenamiento->guardarImagen($request->file('foto'), 'perfiles', 'foto');
        $usuario->update(['foto_perfil' => $ruta]);
        $almacenamiento->eliminar($fotoAnterior);

        return response()->json([
            'mensaje' => 'Tu foto se actualizó.',
            'foto' => asset('storage/' . $ruta),
        ]);
    }

    public function destroy(Request $request, AlmacenamientoSeguroService $almacenamiento): JsonResponse
    {
        $usuario = $request->user();

        $almacenamiento->eliminar($usuario->foto_perfil);
        $usuario->update(['foto_perfil' => null]);

        return response()->json(['mensaje' => 'Quitamos tu foto.']);
    }
}