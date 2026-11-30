<?php

namespace App\Http\Controllers\Cuenta;

use App\Http\Controllers\Controller;
use App\Http\Requests\FechaEspecialRequest;
use App\Models\FechaEspecial;
use App\Models\Ocasion;
use Illuminate\Http\Request;

class FechaEspecialController extends Controller
{
    public function index(Request $request)
    {
        $fechas = FechaEspecial::with('ocasion:id,nombre')
            ->where('cliente_id', $this->clienteId($request))
            ->orderBy('fecha')
            ->get();

        if ($request->wantsJson()) {
            return response()->json(['datos' => $fechas]);
        }

        $ocasiones = Ocasion::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']);

        return view('cuenta.fechas-especiales.index', compact('fechas', 'ocasiones'));
    }

    public function store(FechaEspecialRequest $request)
    {
        $datos = $request->validated();
        $datos['cliente_id'] = $this->clienteId($request);

        $fecha = FechaEspecial::create($datos);

        return response()->json([
            'mensaje' => 'Fecha especial guardada.',
            'datos' => $fecha->load('ocasion:id,nombre'),
        ], 201);
    }

    public function update(FechaEspecialRequest $request, FechaEspecial $fecha)
    {
        $this->verificarDueno($request, $fecha);

        $fecha->update($request->validated());

        return response()->json([
            'mensaje' => 'Fecha especial actualizada.',
            'datos' => $fecha->load('ocasion:id,nombre'),
        ]);
    }

    public function destroy(Request $request, FechaEspecial $fecha)
    {
        $this->verificarDueno($request, $fecha);

        $fecha->delete();

        return response()->json(['mensaje' => 'Fecha especial eliminada.']);
    }
    
    public function proximas(Request $request)
    {
        $hoy = today();
        $limite = today()->addDays(15);

        $fechas = FechaEspecial::with('ocasion:id,nombre')
            ->where('cliente_id', $this->clienteId($request))
            ->where('activo', true)
            ->get()
            ->map(function (FechaEspecial $fecha) use ($hoy) {
                $proxima = $fecha->fecha->copy();

                if ($fecha->es_anual) {
                    $proxima->year($hoy->year);
                    if ($proxima->lt($hoy)) {
                        $proxima->addYear();
                    }
                }

                $fecha->proxima_fecha = $proxima->toDateString();
                $fecha->dias_restantes = (int) $hoy->diffInDays($proxima);

                return $fecha;
            })
            ->filter(fn ($fecha) => $fecha->proxima_fecha >= $hoy->toDateString()
                                 && $fecha->proxima_fecha <= $limite->toDateString())
            ->sortBy('proxima_fecha')
            ->values();

        return response()->json(['datos' => $fechas]);
    }

    private function clienteId(Request $request): int
    {
        $cliente = $request->user()?->cliente;

        abort_if(! $cliente, 403, 'Solo los clientes tienen fechas especiales.');

        return (int) $cliente->id;
    }
    private function verificarDueno(Request $request, FechaEspecial $fecha): void
    {
        abort_if((int) $fecha->cliente_id !== $this->clienteId($request), 403, 'No tiene permiso para esta acción.');
    }
}