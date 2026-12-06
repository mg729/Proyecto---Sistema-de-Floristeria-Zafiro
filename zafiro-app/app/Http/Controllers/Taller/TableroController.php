<?php

namespace App\Http\Controllers\Taller;

use App\Http\Controllers\Controller;
use App\Models\EstadoPedido;
use App\Models\HistorialEstadoPedido;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Tienda;
use App\Services\CheckoutService;
use App\Services\InventarioService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * I5 - Pantalla 5.2: tablero Kanban de preparación.
 * Pendiente, En Armado y Listo van por arreglo (pedido_items.estado_preparacion);
 * En Ruta y Entregado van por pedido (estado del pedido).
 * Se lee con DB::table porque los pedidos son tablas del I4 sin modelo todavía.
 */
class TableroController extends Controller
{
    // web.php: la pantalla con los filtros
    public function pantalla(Request $request)
    {
        return view('taller.tablero.index', [
            'esFlorista' => $request->user()->rolSlug() === 'florista',
            'esAdmin' => $request->user()->rolSlug() === 'admin',
            'tiendas' => Tienda::orderBy('nombre')->get(),
            'floristas' => $this->floristas(),
        ]);
    }

    // api.php: las tarjetas de cada columna en JSON
    public function index(Request $request)
    {
        $empleado = $request->user()->empleado;
        $esFlorista = $request->user()->rolSlug() === 'florista';

        $consulta = DB::table('pedido_items as i')
            ->join('pedidos as p', 'p.id', '=', 'i.pedido_id')
            ->join('estados_pedido as ep', 'ep.id', '=', 'p.estado_pedido_id')
            ->join('clientes as c', 'c.id', '=', 'p.cliente_id')
            ->join('users as uc', 'uc.id', '=', 'c.user_id')
            ->leftJoin('entregas as en', 'en.pedido_id', '=', 'p.id')
            ->leftJoin('turnos_entrega as t', 't.id', '=', 'en.turno_entrega_id')
            ->leftJoin('empleados as ef', 'ef.id', '=', 'i.florista_id')
            ->leftJoin('users as uf', 'uf.id', '=', 'ef.user_id')
            ->where('ep.slug', '<>', 'cancelado')
            ->select(
                'i.id', 'i.pedido_id', 'i.descripcion', 'i.cantidad', 'i.estado_preparacion', 'i.florista_id',
                'p.codigo', 'p.tienda_id', 'ep.slug as estado_pedido',
                // ¿El cliente eligió pagar en efectivo al recibir?
                DB::raw("EXISTS (SELECT 1 FROM pagos pg JOIN metodos_pago mp ON mp.id = pg.metodo_pago_id
                    WHERE pg.pedido_id = p.id AND pg.estado = 'pendiente' AND mp.slug = 'efectivo') as contra_entrega"),
                'uc.nombre as cliente_nombre', 'uc.apellido as cliente_apellido',
                'en.fecha_entrega', 'en.fecha_hora_entrega', 'en.tipo as tipo_entrega', 't.nombre as turno',
                'uf.nombre as florista_nombre', 'uf.apellido as florista_apellido'
            )
            ->orderBy('en.fecha_entrega')
            ->orderBy('p.codigo');

        // El florista solo ve los arreglos asignados a él; el admin puede filtrar
        if ($esFlorista) {
            $consulta->where('i.florista_id', $empleado?->id);
        } elseif ($request->filled('florista')) {
            $consulta->where('i.florista_id', $request->integer('florista'));
        }

        if ($request->filled('tienda')) {
            $consulta->where('p.tienda_id', $request->integer('tienda'));
        }

        // Buscar por código de pedido o por nombre del cliente
        if ($request->filled('buscar')) {
            $buscar = '%' . $request->input('buscar') . '%';
            $consulta->where(function ($q) use ($buscar) {
                $q->where('p.codigo', 'like', $buscar)
                    ->orWhere('uc.nombre', 'like', $buscar)
                    ->orWhere('uc.apellido', 'like', $buscar);
            });
        }

        if ($request->filled('fecha')) {
            $consulta->whereDate('en.fecha_entrega', $request->date('fecha'));
        }

        $items = $consulta->get();

        return response()->json([
            'datos' => [
                // 'pagado' también entra: el checkout del I4 deja pagado el pedido con tarjeta antes del armado
                'pendiente' => $this->porArreglo($items, 'pendiente', ['pendiente', 'en_armado', 'pagado']),
                'en_armado' => $this->porArreglo($items, 'en_armado', ['pendiente', 'en_armado', 'listo_para_entregar', 'pagado']),
                'listo' => $this->porArreglo($items, 'listo', ['en_armado', 'listo_para_entregar', 'pagado']),
                'en_ruta' => $this->porPedido($items, 'en_ruta'),
                'entregado' => $this->porPedido($items, 'entregado')->take(10)->values(),
            ],
        ]);
    }

    // api.php · PATCH /api/taller/pedidos/{pedido}/entrega-tienda: el cliente retiró su pedido en la tienda
    public function entregarEnTienda(Request $request, Pedido $pedido, CheckoutService $checkout)
    {
        if ($request->user()->rolSlug() !== 'admin') {
            return response()->json(['mensaje' => 'Solo el administrador entrega pedidos en tienda.'], 403);
        }

        $datos = $request->validate(
            ['recibido_por' => ['required', 'string', 'max:120']],
            ['required' => 'Escriba quién retiró el pedido.', 'max' => 'No puede pasar de :max caracteres.']
        );

        $entrega = $pedido->entrega;
        $estado = $pedido->estado->slug;
        $efectivo = $checkout->pagoEfectivoPendiente($pedido);
        $faltanArreglos = $pedido->items()->where('estado_preparacion', '<>', 'listo')->exists();

        if (! $entrega || $entrega->tipo !== 'retiro_tienda' || $faltanArreglos
            || ! ($estado === 'pagado' || ($estado === 'listo_para_entregar' && $efectivo))) {
            return response()->json(['mensaje' => 'Este pedido no está listo para entregarse en tienda (debe ser retiro, estar armado y pagado o en efectivo).'], 409);
        }

        DB::transaction(function () use ($pedido, $entrega, $datos, $request, $checkout) {
            $pedido = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            // Efectivo en tienda: I4 aprueba el pago, pasa a Pagado y factura
            $checkout->confirmarPagoEfectivo($pedido, $request->user());

            $entrega->update(['fecha_hora_entrega' => now(), 'recibido_por' => $datos['recibido_por']]);
            $this->cambiarEstadoPedido($pedido->fresh(), 'entregado', ['pagado'], $request->user()->id,
                "Retirado en tienda por {$datos['recibido_por']}.", EstadoPedido::pluck('id', 'slug'));
        });

        return response()->json(['mensaje' => 'Pedido entregado en tienda.']);
    }

    // api.php · GET /api/taller/arreglos/{item}/receta: insumos que lleva el arreglo, para armarlo
    public function receta(Request $request, int $item)
    {
        $arreglo = DB::table('pedido_items as i')
            ->join('pedidos as p', 'p.id', '=', 'i.pedido_id')
            ->where('i.id', $item)
            ->select('i.*', 'p.codigo')
            ->first();

        if (! $arreglo) {
            return response()->json(['mensaje' => 'El arreglo no existe.'], 404);
        }

        // El florista solo puede ver la receta de sus propios arreglos
        if ($request->user()->rolSlug() === 'florista' && (int) $arreglo->florista_id !== (int) $request->user()->empleado?->id) {
            return response()->json(['mensaje' => 'Este arreglo no está asignado a usted.'], 403);
        }

        if ($arreglo->variante_arreglo_id) {
            $insumos = DB::table('receta_items as r')
                ->join('insumos as s', 's.id', '=', 'r.insumo_id')
                ->join('unidades_medida as u', 'u.id', '=', 's.unidad_medida_id')
                ->where('r.variante_arreglo_id', $arreglo->variante_arreglo_id)
                ->select('s.nombre', 'r.cantidad', 'u.abreviatura as unidad')
                ->orderBy('s.nombre')
                ->get();
        } else {
            // Diseño personalizado: sus componentes más la base del diseño
            $insumos = DB::table('diseno_componentes as d')
                ->join('insumos as s', 's.id', '=', 'd.insumo_id')
                ->join('unidades_medida as u', 'u.id', '=', 's.unidad_medida_id')
                ->where('d.diseno_personalizado_id', $arreglo->diseno_personalizado_id)
                ->select('s.nombre', 'd.cantidad', 'u.abreviatura as unidad')
                ->orderBy('s.nombre')
                ->get();

            $base = DB::table('disenos_personalizados as dp')
                ->join('insumos as s', 's.id', '=', 'dp.base_insumo_id')
                ->join('unidades_medida as u', 'u.id', '=', 's.unidad_medida_id')
                ->where('dp.id', $arreglo->diseno_personalizado_id)
                ->select('s.nombre', DB::raw('1 as cantidad'), 'u.abreviatura as unidad')
                ->first();

            if ($base) {
                $insumos->prepend($base);
            }
        }

        return response()->json([
            'datos' => [
                'pedido' => $arreglo->codigo,
                'descripcion' => $arreglo->descripcion,
                'cantidad' => $arreglo->cantidad,
                // Cantidad por arreglo × cuántos arreglos de ese tipo lleva el pedido
                'insumos' => $insumos->map(fn ($s) => [
                    'nombre' => $s->nombre,
                    'cantidad' => round((float) $s->cantidad * $arreglo->cantidad, 2),
                    'unidad' => $s->unidad,
                ])->values(),
            ],
        ]);
    }

    // api.php · PATCH /api/taller/arreglos/{item}/florista: el admin asigna el florista
    public function asignarFlorista(Request $request, PedidoItem $item)
    {
        if ($request->user()->rolSlug() !== 'admin') {
            return response()->json(['mensaje' => 'Solo el administrador asigna floristas.'], 403);
        }

        $datos = $request->validate(['florista_id' => ['required', 'integer']], ['required' => 'Elija un florista.']);

        // Debe ser un empleado activo con rol florista
        $esFlorista = DB::table('empleados as e')
            ->join('roles as r', 'r.id', '=', 'e.rol_id')
            ->where('e.id', $datos['florista_id'])
            ->where('r.slug', 'florista')
            ->where('e.activo', true)
            ->whereNull('e.deleted_at')
            ->exists();

        if (! $esFlorista) {
            return response()->json(['mensaje' => 'Ese empleado no es un florista activo.', 'errors' => ['florista_id' => ['Elija un florista válido.']]], 422);
        }

        if ($item->estado_preparacion === 'listo') {
            return response()->json(['mensaje' => 'Ese arreglo ya está listo.'], 409);
        }

        $item->update(['florista_id' => $datos['florista_id']]);

        return response()->json(['mensaje' => 'Florista asignado.']);
    }

    // api.php · PATCH /api/taller/arreglos/{item}/estado: pendiente → en_armado → listo
    public function cambiarEstado(Request $request, PedidoItem $item, InventarioService $inventario)
    {
        $datos = $request->validate(['estado' => ['required', 'in:en_armado,listo']], ['in' => 'Estado no válido.']);
        $usuario = $request->user();
        $empleadoId = $usuario->empleado?->id;

        // El florista solo mueve sus propios arreglos
        if ($usuario->rolSlug() === 'florista' && (int) $item->florista_id !== (int) $empleadoId) {
            return response()->json(['mensaje' => 'Este arreglo no está asignado a usted.'], 403);
        }

        $siguiente = ['pendiente' => 'en_armado', 'en_armado' => 'listo'][$item->estado_preparacion] ?? null;
        if ($datos['estado'] !== $siguiente) {
            return response()->json(['mensaje' => 'El arreglo no puede pasar a ese estado desde donde está.'], 409);
        }

        if ($datos['estado'] === 'en_armado' && ! $item->florista_id) {
            return response()->json(['mensaje' => 'Primero asigne un florista.'], 409);
        }

        DB::transaction(function () use ($item, $datos, $usuario, $empleadoId, $inventario) {
            $item = PedidoItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $pedido = Pedido::whereKey($item->pedido_id)->lockForUpdate()->firstOrFail();
            $estados = EstadoPedido::pluck('id', 'slug');

            if ($datos['estado'] === 'en_armado') {
                // Descuenta la receta de los lotes (si ya se descontó antes, no repite)
                $inventario->consumirArreglo($item, $pedido->tienda_id, $empleadoId);
                $item->update(['estado_preparacion' => 'en_armado', 'fecha_inicio_armado' => now()]);
                $this->cambiarEstadoPedido($pedido, 'en_armado', ['pendiente'], $usuario->id, 'Comenzó el armado.', $estados);
            } else {
                $item->update(['estado_preparacion' => 'listo', 'fecha_fin_armado' => now()]);

                // Cuando todos sus arreglos están listos, el pedido queda listo para entregar
                $faltan = PedidoItem::where('pedido_id', $pedido->id)->where('estado_preparacion', '<>', 'listo')->exists();
                if (! $faltan) {
                    $cambio = $this->cambiarEstadoPedido($pedido, 'listo_para_entregar', ['pendiente', 'en_armado'], $usuario->id, 'Todos los arreglos están listos.', $estados);
                    if ($cambio) {
                        $pedido->update(['fecha_limite_pago' => now()->addDays(2)]);
                    }
                }
            }
        });

        return response()->json(['mensaje' => $datos['estado'] === 'en_armado' ? 'Arreglo en armado.' : 'Arreglo listo.']);
    }

    // Cambia el estado del pedido solo si está en uno de los permitidos, y lo deja en el historial
    private function cambiarEstadoPedido(Pedido $pedido, string $nuevo, array $desde, int $userId, string $comentario, $estados): bool
    {
        $actual = $estados->search($pedido->estado_pedido_id);
        if (! in_array($actual, $desde, true)) {
            return false;   // por ejemplo, un pedido ya pagado no regresa a "listo para entregar"
        }

        $pedido->update(['estado_pedido_id' => $estados[$nuevo]]);
        HistorialEstadoPedido::create([
            'pedido_id' => $pedido->id,
            'estado_pedido_id' => $estados[$nuevo],
            'user_id' => $userId,
            'comentario' => $comentario,
        ]);

        return true;
    }

    // Una tarjeta por arreglo, solo si el pedido está en uno de los estados indicados
    private function porArreglo(Collection $items, string $preparacion, array $estadosPedido): Collection
    {
        return $items
            ->filter(fn ($i) => $i->estado_preparacion === $preparacion && in_array($i->estado_pedido, $estadosPedido, true))
            ->map(fn ($i) => [
                'item_id' => $i->id,
                'florista_id' => $i->florista_id,
                'estado' => $i->estado_preparacion,
                'pedido' => $i->codigo,
                'cliente' => trim("{$i->cliente_nombre} {$i->cliente_apellido}"),
                'entrega' => $this->textoEntrega($i),
                'descripcion' => ($i->cantidad > 1 ? "{$i->cantidad} × " : '') . $i->descripcion,
                'florista' => $i->florista_id ? trim("{$i->florista_nombre} {$i->florista_apellido}") : null,
                'pago' => match ($i->estado_pedido) {
                    'pagado' => 'Pagado',
                    'listo_para_entregar' => $i->contra_entrega ? 'Pago contra entrega' : 'Esperando pago',
                    default => null,
                },
                'retiro' => $i->tipo_entrega === 'retiro_tienda',
                // Retiro en tienda listo para llevarse: pagado, o se paga en efectivo al retirarlo
                'pedido_id' => $i->pedido_id,
                'entregar_tienda' => $i->tipo_entrega === 'retiro_tienda'
                    && ($i->estado_pedido === 'pagado' || ($i->estado_pedido === 'listo_para_entregar' && $i->contra_entrega)),
            ])
            ->values();
    }

    // Una tarjeta por pedido (para En Ruta y Entregado), con todos sus arreglos
    private function porPedido(Collection $items, string $estadoPedido): Collection
    {
        return $items
            ->where('estado_pedido', $estadoPedido)
            ->groupBy('pedido_id')
            ->map(function ($arreglos) {
                $primero = $arreglos->first();

                return [
                    'item_id' => null,
                    'pedido' => $primero->codigo,
                    'cliente' => trim("{$primero->cliente_nombre} {$primero->cliente_apellido}"),
                    'entrega' => $this->textoEntrega($primero),
                    'descripcion' => $arreglos->map(fn ($i) => ($i->cantidad > 1 ? "{$i->cantidad} × " : '') . $i->descripcion)->implode(', '),
                    'florista' => $arreglos->pluck('florista_nombre')->filter()->unique()->implode(', ') ?: null,
                    'pago' => 'Pagado',
                    'retiro' => $primero->tipo_entrega === 'retiro_tienda',
                    'entregado_en' => $primero->fecha_hora_entrega,
                ];
            })
            ->sortByDesc('entregado_en')
            ->values();
    }

    // "18 nov · Mañana"
    private function textoEntrega(object $item): string
    {
        if (! $item->fecha_entrega) {
            return 'Sin fecha de entrega';
        }

        $fecha = Carbon::parse($item->fecha_entrega)->locale('es')->translatedFormat('j M');

        return $item->turno ? "{$fecha} · {$item->turno}" : $fecha;
    }

    // Empleados con rol florista, para el filtro del admin
    private function floristas(): Collection
    {
        return DB::table('empleados as e')
            ->join('roles as r', 'r.id', '=', 'e.rol_id')
            ->join('users as u', 'u.id', '=', 'e.user_id')
            ->where('r.slug', 'florista')
            ->where('e.activo', true)
            ->whereNull('e.deleted_at')
            ->orderBy('u.nombre')
            ->select('e.id', 'u.nombre', 'u.apellido')
            ->get();
    }
}
