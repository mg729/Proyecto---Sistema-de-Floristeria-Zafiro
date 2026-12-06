<?php

namespace App\Http\Controllers\Taller;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmarEntregaRequest;
use App\Models\Entrega;
use App\Models\EstadoPedido;
use App\Models\HistorialEstadoPedido;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Tienda;
use App\Services\AlmacenamientoSeguroService;
use App\Services\CheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * I5 - Panel del repartidor: entregas a domicilio de pedidos Pagados o con pago en efectivo contra entrega (por salir),
 * En ruta y Entregados. El repartidor ve las suyas y las pagadas que aún no tienen repartidor;
 * el admin ve todas. Se lee con DB::table porque las entregas son tablas del I4 sin modelo todavía.
 */
class RepartidorController extends Controller
{
    // El pedido "p" tiene un pago en efectivo sin cobrar (se cobra al entregar)
    private const EFECTIVO_PENDIENTE = "EXISTS (SELECT 1 FROM pagos pg JOIN metodos_pago mp ON mp.id = pg.metodo_pago_id
        WHERE pg.pedido_id = p.id AND pg.estado = 'pendiente' AND mp.slug = 'efectivo')";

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
            // Salen los pagados y también los listos que se cobran en efectivo al entregar
            ->where(function ($q) {
                $q->whereIn('ep.slug', ['pagado', 'en_ruta', 'entregado'])
                    ->orWhere(fn ($q2) => $q2->where('ep.slug', 'listo_para_entregar')->whereRaw(self::EFECTIVO_PENDIENTE));
            })
            ->select(
                'en.*', 'p.codigo', 'p.tienda_id', 'p.total', 'ep.slug as estado',
                DB::raw(self::EFECTIVO_PENDIENTE . ' as contra_entrega'),
                'z.nombre as zona', 't.nombre as turno',
                'ur.nombre as repartidor_nombre', 'ur.apellido as repartidor_apellido'
            )
            ->orderBy('en.fecha_entrega');

        // El repartidor ve las suyas y las pagadas que todavía no tienen repartidor
        if ($esRepartidor) {
            $consulta->where(function ($q) use ($miId) {
                $q->where('en.repartidor_id', $miId)
                    ->orWhere(function ($q2) {
                        $q2->whereIn('ep.slug', ['pagado', 'listo_para_entregar'])->whereNull('en.repartidor_id');
                    });
            });
        }

        if ($request->filled('tienda')) {
            $consulta->where('p.tienda_id', $request->integer('tienda'));
        }

        // Buscar por código de pedido, destinatario o dirección
        if ($request->filled('buscar')) {
            $buscar = '%' . $request->input('buscar') . '%';
            $consulta->where(function ($q) use ($buscar) {
                $q->where('p.codigo', 'like', $buscar)
                    ->orWhere('en.nombre_destinatario', 'like', $buscar)
                    ->orWhere('en.direccion_entrega', 'like', $buscar);
            });
        }

        $entregas = $consulta->get();

        // Los arreglos de cada pedido, para mostrar qué se lleva
        $arreglos = DB::table('pedido_items')
            ->whereIn('pedido_id', $entregas->pluck('pedido_id'))
            ->get()
            ->groupBy('pedido_id');

        $tarjetas = $entregas->map(fn ($e) => [
            'entrega_id' => $e->id,
            // Solo el repartidor mueve sus entregas (o toma una pagada sin repartidor)
            'puede_mover' => $esRepartidor && (! $e->repartidor_id || (int) $e->repartidor_id === (int) $miId),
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
            'cobrar' => $e->contra_entrega ? $e->total : null,   // monto a cobrar en efectivo al entregar
            'descripcion' => ($arreglos[$e->pedido_id] ?? collect())
                ->map(fn ($i) => ($i->cantidad > 1 ? "{$i->cantidad} × " : '') . $i->descripcion)
                ->implode(', '),
        ]);

        return response()->json([
            'datos' => [
                'por_salir' => $tarjetas->whereIn('estado', ['pagado', 'listo_para_entregar'])->values(),
                'en_ruta' => $tarjetas->where('estado', 'en_ruta')->values(),
                'entregadas' => $tarjetas->where('estado', 'entregado')->sortByDesc('entregado_en')->take(10)->values(),
            ],
        ]);
    }

    // api.php · PATCH /api/repartidor/entregas/{entrega}/salida: el repartidor toma el pedido y sale
    public function salirARuta(Request $request, Entrega $entrega, CheckoutService $checkout)
    {
        $miId = $request->user()->empleado?->id;

        // Con efectivo contra entrega sale sin estar pagado: el pago se confirma al entregar
        $permitidos = $checkout->pagoEfectivoPendiente(Pedido::findOrFail($entrega->pedido_id))
            ? ['pagado', 'listo_para_entregar']
            : ['pagado'];

        $error = $this->validarMovimiento($request, $entrega, $permitidos, $miId);
        if ($error) {
            return $error;
        }

        // Defensa: no sale si algún arreglo no está listo
        $faltanArreglos = PedidoItem::where('pedido_id', $entrega->pedido_id)->where('estado_preparacion', '<>', 'listo')->exists();
        if ($faltanArreglos) {
            return response()->json(['mensaje' => 'Los arreglos de este pedido todavía no están listos.'], 409);
        }

        DB::transaction(function () use ($entrega, $miId, $request) {
            $entrega->update(['repartidor_id' => $miId, 'fecha_hora_salida' => now()]);
            $this->cambiarEstado($entrega->pedido_id, 'en_ruta', $request->user()->id, 'El repartidor salió con el pedido.');
        });

        return response()->json(['mensaje' => 'Pedido en ruta.']);
    }

    // api.php · POST /api/repartidor/entregas/{entrega}/confirmacion: entregado, con foto de evidencia
    public function confirmarEntrega(ConfirmarEntregaRequest $request, Entrega $entrega, AlmacenamientoSeguroService $almacenamiento, CheckoutService $checkout)
    {
        $miId = $request->user()->empleado?->id;

        $error = $this->validarMovimiento($request, $entrega, ['en_ruta'], $miId);
        if ($error) {
            return $error;
        }

        // La foto pasa por los 4 candados antes de guardar nada
        $foto = $almacenamiento->guardarImagen($request->file('foto_evidencia'), 'entregas', 'foto_evidencia');

        try {
            DB::transaction(function () use ($entrega, $request, $foto, $checkout) {
                // Si se cobra en efectivo: I4 aprueba el pago, pasa a Pagado y factura (antes de Entregado)
                $checkout->confirmarPagoEfectivo(Pedido::whereKey($entrega->pedido_id)->lockForUpdate()->firstOrFail(), $request->user());

                $entrega->update([
                    'fecha_hora_entrega' => now(),
                    'recibido_por' => $request->validated('recibido_por'),
                    'observaciones' => $request->validated('observaciones'),
                    'foto_evidencia' => $foto,
                ]);
                $this->cambiarEstado($entrega->pedido_id, 'entregado', $request->user()->id, 'Entregado a ' . $request->validated('recibido_por') . '.');
            });
        } catch (\Throwable $e) {
            $almacenamiento->eliminar($foto);   // si algo falla (ej. la factura), no queda una foto huérfana
            throw $e;
        }

        return response()->json(['mensaje' => 'Entrega confirmada.']);
    }

    // Reglas comunes: solo el repartidor, entrega a domicilio, en un estado permitido y suya (o sin repartidor)
    private function validarMovimiento(Request $request, Entrega $entrega, array $estadosPermitidos, ?int $miId)
    {
        if ($request->user()->rolSlug() !== 'repartidor') {
            return response()->json(['mensaje' => 'Solo el repartidor puede mover sus entregas.'], 403);
        }

        if ($entrega->repartidor_id && (int) $entrega->repartidor_id !== (int) $miId) {
            return response()->json(['mensaje' => 'Esta entrega es de otro repartidor.'], 403);
        }

        $estado = DB::table('pedidos as p')
            ->join('estados_pedido as ep', 'ep.id', '=', 'p.estado_pedido_id')
            ->where('p.id', $entrega->pedido_id)
            ->value('ep.slug');

        if ($entrega->tipo !== 'domicilio' || ! in_array($estado, $estadosPermitidos, true)) {
            return response()->json(['mensaje' => 'La entrega no está en el estado correcto para esta acción.'], 409);
        }

        return null;
    }

    // Cambia el estado del pedido y lo deja en el historial
    private function cambiarEstado(int $pedidoId, string $slug, int $userId, string $comentario): void
    {
        $estadoId = EstadoPedido::where('slug', $slug)->value('id');

        Pedido::whereKey($pedidoId)->update(['estado_pedido_id' => $estadoId]);
        HistorialEstadoPedido::create([
            'pedido_id' => $pedidoId,
            'estado_pedido_id' => $estadoId,
            'user_id' => $userId,
            'comentario' => $comentario,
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
