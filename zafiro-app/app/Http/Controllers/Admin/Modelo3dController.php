<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Modelo3dRequest;
use App\Models\Modelo3d;
use Illuminate\Http\Request;

class Modelo3dController extends Controller
{
    public function index(Request $request)
    {
        $modelos = Modelo3d::orderBy('nombre')->get();

        if ($request->wantsJson()) {
            return response()->json(['datos' => $modelos]);
        }

        return view('admin.modelos-3d.index', compact('modelos'));
    }

    public function store(Modelo3dRequest $request)
    {
        $modelo = Modelo3d::create($request->validated());

        return response()->json(['mensaje' => 'Modelo 3D creado correctamente.', 'datos' => $modelo], 201);
    }

    public function update(Modelo3dRequest $request, Modelo3d $modelo3d)
    {
        $modelo3d->update($request->validated());

        return response()->json(['mensaje' => 'Modelo 3D actualizado correctamente.', 'datos' => $modelo3d]);
    }

    public function destroy(Modelo3d $modelo3d)
    {
        $modelo3d->update(['activo' => false]);

        return response()->json(['mensaje' => 'Modelo 3D desactivado.', 'datos' => $modelo3d]);
    }
}