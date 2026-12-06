<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExcepcionAgendaRequest;
use App\Models\ExcepcionAgenda;
use App\Models\Tienda;
use App\Models\TurnoEntrega;

class ExcepcionAgendaController extends Controller
{
    public function pantalla()
    {
        return view('admin.excepciones.index', [
            'tiendas' => Tienda::orderBy('nombre')->get(),
            'turnos' => TurnoEntrega::orderBy('hora_inicio')->get(),
        ]);
    }

    public function index()
    {
        return response()->json([
            'datos' => ExcepcionAgenda::with(['tienda', 'turno'])->orderByDesc('fecha')->get(),
        ]);
    }

    public function store(ExcepcionAgendaRequest $request)
    {
        $excepcion = ExcepcionAgenda::create($request->validated())->load(['tienda', 'turno']);

        return response()->json(['mensaje' => 'Excepción creada.', 'datos' => $excepcion], 201);
    }

    public function update(ExcepcionAgendaRequest $request, ExcepcionAgenda $excepcion)
    {
        $excepcion->update($request->validated());

        return response()->json(['mensaje' => 'Excepción actualizada.', 'datos' => $excepcion->load(['tienda', 'turno'])]);
    }

    public function destroy(ExcepcionAgenda $excepcion)
    {
        $excepcion->delete();

        return response()->json(['mensaje' => 'Excepción eliminada.', 'datos' => ['id' => $excepcion->id]]);
    }
}
