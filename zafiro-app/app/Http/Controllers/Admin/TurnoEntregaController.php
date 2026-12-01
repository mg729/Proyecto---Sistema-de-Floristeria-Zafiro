<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TurnoEntregaRequest;
use App\Models\Tienda;
use App\Models\TiendaTurno;
use App\Models\TurnoEntrega;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TurnoEntregaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $turnos = TurnoEntrega::with('cupos.tienda')->orderBy('hora_inicio')->get();

        if ($request->wantsJson()) {
            return response()->json(['datos' => $turnos]);
        }

        $tiendas = Tienda::orderBy('nombre')->get();

        return view('admin.turnos.index', compact('turnos', 'tiendas'));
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
    public function store(TurnoEntregaRequest $request)
    {
        $datos = $request->validated();

        $turno = DB::transaction(function () use ($datos) {
            $turno = TurnoEntrega::create([
                'nombre' => $datos['nombre'],
                'hora_inicio' => $datos['hora_inicio'],
                'hora_fin' => $datos['hora_fin'],
                'activo' => $datos['activo'],
            ]);

            TiendaTurno::updateOrCreate(
                ['tienda_id' => $datos['tienda_id'], 'turno_entrega_id' => $turno->id],
                ['cupo_maximo' => $datos['cupo_maximo'], 'activo' => $datos['activo']]
            );

            return $turno->load('cupos.tienda');
        });

        return response()->json(['mensaje' => 'Turno creado.', 'datos' => $turno], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(TurnoEntrega $turno)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TurnoEntrega $turno)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TurnoEntregaRequest $request, TurnoEntrega $turno)
    {
        $datos = $request->validated();

        $turno = DB::transaction(function () use ($datos, $turno) {
            $turno->update([
                'nombre' => $datos['nombre'],
                'hora_inicio' => $datos['hora_inicio'],
                'hora_fin' => $datos['hora_fin'],
                'activo' => $datos['activo'],
            ]);

            TiendaTurno::updateOrCreate(
                ['tienda_id' => $datos['tienda_id'], 'turno_entrega_id' => $turno->id],
                ['cupo_maximo' => $datos['cupo_maximo'], 'activo' => $datos['activo']]
            );

            return $turno->load('cupos.tienda');
        });

        return response()->json(['mensaje' => 'Turno actualizado.', 'datos' => $turno]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TurnoEntrega $turno)
    {
        $turno->update(['activo' => false]);

        return response()->json(['mensaje' => 'Turno desactivado.', 'datos' => $turno]);
    }
}
