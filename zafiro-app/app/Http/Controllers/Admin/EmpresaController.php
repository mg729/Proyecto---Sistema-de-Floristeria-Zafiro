<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmpresaRequest;
use App\Models\Empresa;
use App\Services\AlmacenamientoSeguroService;
use Illuminate\Http\JsonResponse;

class EmpresaController extends Controller
{
    public function update(EmpresaRequest $request, AlmacenamientoSeguroService $almacenamiento): JsonResponse
    {
        $empresa = Empresa::firstOrFail();
        $datos = $request->safe()->except('logo');
        $logoAnterior = null;

        if ($request->hasFile('logo')) {
            $logoAnterior = $empresa->logo;
            $datos['logo'] = $almacenamiento->guardarImagen($request->file('logo'), 'empresa', 'logo');
        }

        $empresa->update($datos);
        $almacenamiento->eliminar($logoAnterior);

        return response()->json([
            'mensaje' => 'Datos de la empresa guardados.',
            'logo' => $empresa->logo ? asset('storage/' . $empresa->logo) : null,
        ]);
    }

    public function quitarLogo(AlmacenamientoSeguroService $almacenamiento): JsonResponse
    {
        $empresa = Empresa::firstOrFail();
        $almacenamiento->eliminar($empresa->logo);
        $empresa->update(['logo' => null]);

        return response()->json(['mensaje' => 'Logo eliminado.']);
    }
}