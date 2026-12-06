<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TurnoEntregaRequest;
use App\Models\Tienda;
use App\Models\TiendaTurno;
use App\Models\TurnoEntrega;
use Illuminate\Support\Facades\DB;

class TurnoEntregaController extends Controller
{
    /** La pantalla (web.php): solo manda lo que necesitan los selects; la tabla se llena por Fetch con index(). */
    public function pantalla()
    {
        return view('admin.turnos.index', [
            'tiendas' => Tienda::orderBy('nombre')->get(),
        ]);
    }

    /** La lista en JSON (api.php). */
    public function index()
    {
        return response()->json([
            'datos' => TurnoEntrega::with('cupos.tienda')->orderBy('hora_inicio')->get(),
        ]);
    }

    public function store(TurnoEntregaRequest $request)
    {
        $turno = DB::transaction(fn () => $this->guardar(new TurnoEntrega(), $request->validated()));

        return response()->json(['mensaje' => 'Turno creado.', 'datos' => $turno], 201);
    }

    public function update(TurnoEntregaRequest $request, TurnoEntrega $turno)
    {
        $turno = DB::transaction(fn () => $this->guardar($turno, $request->validated()));

        return response()->json(['mensaje' => 'Turno actualizado.', 'datos' => $turno]);
    }

    /** El turno no tiene "activo": se apaga su cupo en todas las tiendas. */
    public function destroy(TurnoEntrega $turno)
    {
        TiendaTurno::where('turno_entrega_id', $turno->id)->update(['activo' => false]);

        return response()->json([
            'mensaje' => 'Turno desactivado en todas las tiendas.',
            'datos' => $turno->load('cupos.tienda'),
        ]);
    }

    /** Guarda el turno y su cupo para la tienda escogida. */
    private function guardar(TurnoEntrega $turno, array $datos): TurnoEntrega
    {
        $turno->fill([
            'nombre' => $datos['nombre'],
            'hora_inicio' => $datos['hora_inicio'],
            'hora_fin' => $datos['hora_fin'],
        ])->save();

        TiendaTurno::updateOrCreate(
            ['tienda_id' => $datos['tienda_id'], 'turno_entrega_id' => $turno->id],
            ['cupo_maximo' => $datos['cupo_maximo'], 'activo' => $datos['activo']]
        );

        return $turno->load('cupos.tienda');
    }
}
