<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExcepcionAgendaRequest;
use App\Models\ExcepcionAgenda;
use App\Models\Tienda;
use App\Models\TurnoEntrega;
use Illuminate\Http\Request;

class ExcepcionAgendaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $excepciones = ExcepcionAgenda::with(['tienda', 'turno'])->orderBy('fecha')->get();

        if ($request->wantsJson()) {
            return response()->json(['datos' => $excepciones]);
        }

        $tiendas = Tienda::orderBy('nombre')->get();
        $turnos = TurnoEntrega::orderBy('hora_inicio')->get();

        return view('admin.excepciones.index', compact('excepciones', 'tiendas', 'turnos'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ExcepcionAgendaRequest $request)
    {
        $excepcion = ExcepcionAgenda::create($request->validated())->load(['tienda', 'turno']);

        return response()->json(['mensaje' => 'Excepción creada.', 'datos' => $excepcion], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(ExcepcionAgenda $excepcion)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ExcepcionAgenda $excepcion)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ExcepcionAgendaRequest $request, ExcepcionAgenda $excepcion)
    {
        $excepcion->update($request->validated());

        return response()->json(['mensaje' => 'Excepción actualizada.', 'datos' => $excepcion->load(['tienda', 'turno'])]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ExcepcionAgenda $excepcion)
    {
        $excepcion->update(['activo' => false]);

        return response()->json(['mensaje' => 'Excepción desactivada.', 'datos' => $excepcion]);
    }
}
