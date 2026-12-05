<?php

namespace App\Services;

use App\Models\ExcepcionAgenda;
use App\Models\Tienda;
use App\Models\TiendaTurno;
use App\Models\TurnoEntrega;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AgendaService
{

    public function cupoMaximo(int $tiendaId, int $turnoId, string $fecha): int
    {
        $excepcion = ExcepcionAgenda::where('tienda_id', $tiendaId)
            ->where('turno_entrega_id', $turnoId)
            ->whereDate('fecha', $fecha)
            ->first();

        if ($excepcion) {
            return (int) $excepcion->cupo_maximo;
        }

        $cupo = TiendaTurno::where('tienda_id', $tiendaId)
            ->where('turno_entrega_id', $turnoId)
            ->where('activo', true)
            ->first();

        return $cupo ? (int) $cupo->cupo_maximo : 0;
    }

    public function ocupados(int $tiendaId, int $turnoId, string $fecha): int
    {
        return DB::table('entregas as e')
            ->join('pedidos as p', 'p.id', '=', 'e.pedido_id')
            ->join('estados_pedido as s', 's.id', '=', 'p.estado_pedido_id')
            ->where('p.tienda_id', $tiendaId)
            ->where('e.turno_entrega_id', $turnoId)
            ->where('e.fecha_entrega', $fecha)
            ->where('s.slug', '!=', 'cancelado')
            ->count();
    }

    public function disponibles(int $tiendaId, int $turnoId, string $fecha): int
    {
        return max(0, $this->cupoMaximo($tiendaId, $turnoId, $fecha) - $this->ocupados($tiendaId, $turnoId, $fecha));
    }

    public function cuposDelMes(Tienda $tienda, string $mes): array
    {
        $inicio = Carbon::createFromFormat('Y-m-d', $mes . '-01')->startOfDay();
        $fin = $inicio->copy()->endOfMonth();

        $normales = TiendaTurno::with('turno')
            ->where('tienda_id', $tienda->id)
            ->where('activo', true)
            ->get()
            ->sortBy(fn ($c) => $c->turno->hora_inicio);

        $excepciones = ExcepcionAgenda::where('tienda_id', $tienda->id)
            ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
            ->get()
            ->mapWithKeys(fn ($e) => [Carbon::parse($e->fecha)->toDateString() . '|' . $e->turno_entrega_id => $e]);

        $ocupados = DB::table('entregas as e')
            ->join('pedidos as p', 'p.id', '=', 'e.pedido_id')
            ->join('estados_pedido as s', 's.id', '=', 'p.estado_pedido_id')
            ->where('p.tienda_id', $tienda->id)
            ->where('s.slug', '!=', 'cancelado')
            ->whereBetween('e.fecha_entrega', [$inicio->toDateString(), $fin->toDateString()])
            ->groupBy('e.fecha_entrega', 'e.turno_entrega_id')
            ->select('e.fecha_entrega', 'e.turno_entrega_id', DB::raw('COUNT(*) as total'))
            ->get()
            ->mapWithKeys(fn ($r) => [$r->fecha_entrega . '|' . $r->turno_entrega_id => (int) $r->total]);

        $limite = now()->addHours((int) $tienda->horas_preparacion_min);

        $dias = [];
        for ($dia = $inicio->copy(); $dia->lte($fin); $dia->addDay()) {
            $fecha = $dia->toDateString();
            $turnos = [];

            foreach ($normales as $cupoNormal) {
                $turno = $cupoNormal->turno;
                $clave = $fecha . '|' . $turno->id;
                $excepcion = $excepciones->get($clave);

                $cupo = $excepcion ? (int) $excepcion->cupo_maximo : (int) $cupoNormal->cupo_maximo;
                $usados = $ocupados->get($clave, 0);
                $quedan = max(0, $cupo - $usados);
                $inicioTurno = Carbon::parse($fecha . ' ' . $turno->hora_inicio);

                $turnos[] = [
                    'turno_id' => $turno->id,
                    'nombre' => $turno->nombre,
                    'hora_inicio' => substr($turno->hora_inicio, 0, 5),
                    'hora_fin' => substr($turno->hora_fin, 0, 5),
                    'cupo' => $cupo,
                    'ocupados' => $usados,
                    'disponibles' => $quedan,
                    'motivo' => $excepcion?->motivo,
                    'disponible' => $quedan > 0 && $inicioTurno->gte($limite),
                ];
            }

            $dias[$fecha] = [
                'fecha' => $fecha,
                'hay_cupo' => collect($turnos)->contains('disponible', true),
                'turnos' => $turnos,
            ];
        }

        return $dias;
    }

    public function verificarCupo(int $tiendaId, int $turnoId, string $fecha): void
    {
        TiendaTurno::where('tienda_id', $tiendaId)
            ->where('turno_entrega_id', $turnoId)
            ->lockForUpdate()
            ->first();

        $tienda = Tienda::findOrFail($tiendaId);
        $turno = TurnoEntrega::findOrFail($turnoId);

        $inicioTurno = Carbon::parse($fecha . ' ' . $turno->hora_inicio);
        if ($inicioTurno->lt(now()->addHours((int) $tienda->horas_preparacion_min))) {
            throw ValidationException::withMessages([
                'fecha_entrega' => 'Ese turno ya no alcanza el tiempo de preparación. Escoge otra fecha u otro turno.',
            ]);
        }

        if ($this->disponibles($tiendaId, $turnoId, $fecha) <= 0) {
            throw ValidationException::withMessages([
                'turno_entrega_id' => 'Ese turno ya no tiene cupo para esa fecha. Escoge otro.',
            ]);
        }
    }
}
