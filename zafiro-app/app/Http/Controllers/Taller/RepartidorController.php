<?php

namespace App\Http\Controllers\Taller;

use App\Http\Controllers\Controller;
use App\Models\Tienda;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * I5 - Panel del repartidor: entregas a domicilio de pedidos Pagados (por salir),
 * En ruta y Entregados. El repartidor ve las suyas y las pagadas que aún no tienen repartidor;
 * el admin ve todas. Se lee con DB::table porque las entregas son tablas del I4 sin modelo todavía.
 */
class RepartidorController extends Controller
{
    // web.php: la pantalla
    public function pantalla(Request $request)
    {
        return view('taller.repartidor.index', [
            'esRepartidor' => $request->user()->rolSlug() === 'repartidor',
            'tiendas' => Tienda::orderBy('nombre')->get(),
        ]);
    }

    // api.php: las entregas de cada sección en JSON
    public function index(Request $request)
    {
        $esRepartidor = $request->user()->rolSlug() === 'repartidor';

        $miId = $request->user()->empleado?->id;

        $consulta = DB::table('entregas as en')
            ->join('pedidos as p', 'p.id', '=', 'en.pedido_id')
            ->join('estados_pedido as ep', 'ep.id', '=', 'p.estado_pedido_id')
            ->leftJoin('zonas as z', 'z.id', '=', 'en.zona_id')
            ->leftJoin('turnos_entrega as t', 't.id', '=', 'en.turno_entrega_id')
            ->leftJoin('empleados as er', 'er.id', '=', 'en.repartidor_id')
            ->leftJoin('users as ur', 'ur.id', '=', 'er.user_id')
            ->where('en.tipo', 'domicilio')
            ->whereIn('ep.slug', ['pagado', 'en_ruta', 'entregado'])
            ->select(
                'en.*', 'p.codigo', 'p.tienda_id', 'ep.slug as estado',
                'z.nombre as zona', 't.nombre as turno',
                'ur.nombre as repartidor_nombre', 'ur.apellido as repartidor_apellido'
            )
            ->orderBy('en.fecha_entrega');

        // El repartidor ve las suyas y las pagadas que todavía no tienen repartidor
        if ($esRepartidor) {
            $consulta->where(function ($q) use ($miId) {
                $q->where('en.repartidor_id', $miId)
                    ->orWhere(function ($q2) {
                        $q2->where('ep.slug', 'pagado')->whereNull('en.repartidor_id');
                    });
            });
        }

        if ($request->filled('tienda')) {
            $consulta->where('p.tienda_id', $request->integer('tienda'));
        }

        $entregas = $consulta->get();

        // Los arreglos de cada pedido, para mostrar qué se lleva
        $arreglos = DB::table('pedido_items')
            ->whereIn('pedido_id', $entregas->pluck('pedido_id'))
            ->get()
            ->groupBy('pedido_id');

        $tarjetas = $entregas->map(fn ($e) => [
            'pedido' => $e->codigo,
            'estado' => $e->estado,
            'destinatario' => $e->nombre_destinatario,
            'telefono' => $e->telefono_destinatario,
            'direccion' => $e->direccion_entrega,
            'referencias' => $e->referencias,
            'zona' => $e->zona,
            'entrega' => $this->textoEntrega($e->fecha_entrega, $e->turno),
            'sorpresa' => (bool) $e->es_sorpresa,
            'repartidor' => $e->repartidor_id ? trim("{$e->repartidor_nombre} {$e->repartidor_apellido}") : null,
            'salida' => $this->hora($e->fecha_hora_salida),
            'entregado_en' => $e->fecha_hora_entrega,
            'entregado_texto' => $this->hora($e->fecha_hora_entrega),
            'recibido_por' => $e->recibido_por,
            'descripcion' => ($arreglos[$e->pedido_id] ?? collect())
                ->map(fn ($i) => ($i->cantidad > 1 ? "{$i->cantidad} × " : '') . $i->descripcion)
                ->implode(', '),
        ]);

        return response()->json([
            'datos' => [
                'por_salir' => $tarjetas->where('estado', 'pagado')->values(),
                'en_ruta' => $tarjetas->where('estado', 'en_ruta')->values(),
                'entregadas' => $tarjetas->where('estado', 'entregado')->sortByDesc('entregado_en')->take(10)->values(),
            ],
        ]);
    }

    // "18 nov · Tarde"
    private function textoEntrega(?string $fecha, ?string $turno): string
    {
        if (! $fecha) {
            return 'Sin fecha';
        }

        $texto = Carbon::parse($fecha)->locale('es')->translatedFormat('j M');

        return $turno ? "{$texto} · {$turno}" : $texto;
    }

    // "18 nov, 3:45 p. m."
    private function hora(?string $fechaHora): ?string
    {
        return $fechaHora ? Carbon::parse($fechaHora)->locale('es')->translatedFormat('j M, g:i a') : null;
    }
}
