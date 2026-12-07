<?php

namespace App\Http\Controllers\Cuenta;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiltroPedidoRequest;
use App\Models\EstadoPedido;
use App\Models\Pedido;
use App\Models\PedidoItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HistorialPedidoController extends Controller
{
    private const GRUPOS = [
        'en_curso' => ['pendiente', 'en_armado', 'listo_para_entregar', 'pagado', 'en_ruta'],
        'entregado' => ['entregado'],
        'cancelado' => ['cancelado'],
    ];

    public function vista(): View
    {
        return view('cuenta.pedidos');
    }

    public function index(FiltroPedidoRequest $request): JsonResponse
    {
        $filtros = $request->validated();
        $buscar = trim($filtros['buscar'] ?? '');

        $consulta = Pedido::whereBelongsTo($request->user()->cliente)
            ->when($filtros['periodo'] ?? null, fn ($q, $dias) => $q->where('created_at', '>=', now()->subDays((int) $dias)->startOfDay()))
            ->when($buscar !== '', function ($q) use ($buscar) {
                $patron = '%' . addcslashes($buscar, '%_\\') . '%';

                $q->where(function ($c) use ($patron) {
                    $c->where('codigo', 'like', $patron)
                        ->orWhereHas('entrega', fn ($entrega) => $entrega->where('nombre_destinatario', 'like', $patron))
                        ->orWhereHas('items', fn ($item) => $item->where('descripcion', 'like', $patron));
                });
            });

        $estados = $this->estados();
        $conteos = null;

        if ($request->integer('page', 1) === 1) {
            $porEstado = (clone $consulta)->pluck('estado_pedido_id')->countBy()
                ->mapWithKeys(fn ($total, $estadoId) => [$estados[$estadoId]->slug => $total]);

            $conteos = ['todos' => $porEstado->sum()];
            foreach (self::GRUPOS as $nombre => $slugs) {
                $conteos[$nombre] = $porEstado->only($slugs)->sum();
            }
        }

        $pedidos = $consulta
            ->when(self::GRUPOS[$filtros['estado'] ?? ''] ?? null, fn ($q, $slugs) => $q->whereIn('estado_pedido_id', $estados->whereIn('slug', $slugs)->keys()))
            ->with(['entrega:id,pedido_id,tipo,fecha_entrega', ...$this->relacionesDeArticulos()])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->simplePaginate(6);

        return response()->json([
            'pedidos' => $pedidos->getCollection()->map(function (Pedido $pedido) use ($estados) {
                $primero = $pedido->items->first();
                $otros = $pedido->items->count() - 1;

                return [
                    'id' => $pedido->id,
                    'codigo' => $pedido->codigo,
                    'fecha' => $pedido->created_at->format('d/m/Y'),
                    'estado' => $this->estado($estados[$pedido->estado_pedido_id]),
                    'total' => (float) $pedido->total,
                    'articulos' => (int) $pedido->items->sum('cantidad'),
                    'resumen' => $primero ? $primero->descripcion . ($otros > 0 ? " y {$otros} más" : '') : 'Pedido sin artículos',
                    'imagen' => $primero ? $this->imagen($primero) : null,
                    'es_diseno' => (bool) $primero?->diseno_personalizado_id,
                    'tipo_entrega' => $pedido->entrega?->tipo,
                    'fecha_entrega' => $pedido->entrega?->fecha_entrega->format('d/m/Y'),
                ];
            }),
            'hay_mas' => $pedidos->hasMorePages(),
            'conteos' => $conteos,
        ]);
    }

    public function show(Request $request, Pedido $pedido): JsonResponse
    {
        abort_unless((int) $pedido->cliente_id === (int) $request->user()->cliente->id, 404);

        $pedido->load([
            'tienda:id,nombre',
            'entrega.turno',
            'factura:id,pedido_id,estado',
            'pagos.metodoPago:id,nombre,slug',
            'historial' => fn ($q) => $q->orderBy('created_at')->orderBy('id'),
            ...$this->relacionesDeArticulos(),
        ]);

        $estados = $this->estados();
        $entrega = $pedido->entrega;
        $pago = $pedido->pagos->whereIn('estado', ['aprobado', 'pendiente'])->sortByDesc('id')->first();
        $efectivoPendiente = $pago?->estado === 'pendiente' && $pago->metodoPago?->slug === 'efectivo';
        $listo = $estados[$pedido->estado_pedido_id]->slug === 'listo_para_entregar';

        return response()->json([
            'codigo' => $pedido->codigo,
            'fecha' => $pedido->created_at->format('d/m/Y h:i A'),
            'estado' => $this->estado($estados[$pedido->estado_pedido_id]),
            'tienda' => $pedido->tienda->nombre,
            'notas' => $pedido->notas_cliente,
            'motivo_cancelacion' => $pedido->motivo_cancelacion,
            'items' => $pedido->items->map(fn (PedidoItem $item) => [
                'descripcion' => $item->descripcion,
                'cantidad' => $item->cantidad,
                'total' => round($item->cantidad * $item->precio_unitario - $item->descuento, 2),
                'para' => $item->dedicatoria_para,
                'imagen' => $this->imagen($item),
                'diseno' => $item->diseno_personalizado_id ? ($item->diseno?->nombre ?? 'Diseño personalizado') : null,
            ]),
            'totales' => [
                'subtotal' => (float) $pedido->subtotal,
                'descuento' => (float) $pedido->descuento_cupon,
                'envio' => (float) $pedido->costo_envio,
                'isv' => (float) $pedido->isv,
                'total' => (float) $pedido->total,
            ],
            'entrega' => $entrega ? [
                'tipo' => $entrega->tipo,
                'fecha' => $entrega->fecha_entrega->format('d/m/Y'),
                'turno' => $entrega->turno ? "{$entrega->turno->nombre}, " . substr($entrega->turno->hora_inicio, 0, 5) . ' a ' . substr($entrega->turno->hora_fin, 0, 5) : null,
                'destinatario' => $entrega->nombre_destinatario,
                'telefono' => $entrega->telefono_destinatario,
                'direccion' => $entrega->direccion_entrega,
                'referencias' => $entrega->referencias,
                'es_sorpresa' => $entrega->es_sorpresa,
                'recibido_por' => $entrega->recibido_por,
                'entregado_en' => $entrega->fecha_hora_entrega?->format('d/m/Y h:i A'),
            ] : null,
            'linea' => $this->lineaDeTiempo($pedido, $estados),
            'factura_url' => $pedido->factura?->estado === 'emitida' ? route('facturas.mostrar', $pedido->factura) : null,
            'pago' => $pago ? [
                'metodo' => $pago->metodoPago?->nombre ?? 'Pago',
                'detalle' => $pago->tarjeta_ultimos4 ? trim(($pago->tarjeta_marca ?? 'Tarjeta') . ' •••• ' . $pago->tarjeta_ultimos4) : null,
                'estado' => $efectivoPendiente ? 'Se cobra al entregar' : ($pago->estado === 'aprobado' ? 'Aprobado' : 'Pendiente'),
            ] : null,
            'pago_url' => $listo && ! $efectivoPendiente ? route('pedido.confirmacion', $pedido) : null,
            'cambiar_pago_url' => $listo && $efectivoPendiente ? route('pedido.confirmacion', $pedido) : null,
        ]);
    }

    private function relacionesDeArticulos(): array
    {
        return [
            'items' => fn ($q) => $q->orderBy('id'),
            'items.diseno' => fn ($q) => $q->withTrashed(),
            'items.variante.arreglo' => fn ($q) => $q->withTrashed(),
            'items.variante.arreglo.imagenes' => fn ($q) => $q->orderBy('orden'),
        ];
    }

    private function estados(): Collection
    {
        $estados = Cache::remember('estados_pedido', now()->addHour(), fn () => EstadoPedido::orderBy('orden')
            ->get(['id', 'nombre', 'slug', 'color_hex', 'orden'])
            ->toArray());

        return collect($estados)->map(fn ($estado) => (object) $estado)->keyBy('id');
    }

    private function estado(object $estado): array
    {
        return ['nombre' => $estado->nombre, 'slug' => $estado->slug, 'color' => $estado->color_hex];
    }

    private function imagen(PedidoItem $item): ?string
    {
        if ($item->diseno_personalizado_id) {
            return $item->diseno?->imagen_previa ? asset('storage/' . $item->diseno->imagen_previa) : null;
        }

        $foto = $item->variante?->arreglo?->imagenes->first();

        return $foto ? asset($foto->ruta) : null;
    }

    private function lineaDeTiempo(Pedido $pedido, Collection $estados): array
    {
        $actual = $estados[$pedido->estado_pedido_id];

        $flujo = $estados
            ->where('slug', '!=', 'cancelado')
            ->when($pedido->entrega?->tipo === 'retiro_tienda', fn ($lista) => $lista->where('slug', '!=', 'en_ruta'));

        $registros = $pedido->historial->isNotEmpty()
            ? $pedido->historial->map(fn ($registro) => ['estado' => $estados[$registro->estado_pedido_id], 'comentario' => $registro->comentario, 'fecha' => $registro->created_at])
            : collect([['estado' => $actual, 'comentario' => null, 'fecha' => $pedido->created_at]]);

        $ultimo = $registros->count() - 1;

        $pasos = $registros->values()->map(fn ($registro, $indice) => [
            'nombre' => $registro['estado']->nombre,
            'fecha' => $registro['fecha']->format('d/m/Y h:i A'),
            'comentario' => $registro['comentario'],
            'estado' => match (true) {
                $registro['estado']->slug === 'cancelado' => 'cancelado',
                $indice === $ultimo => 'actual',
                default => 'hecho',
            },
        ]);

        if ($actual->slug !== 'cancelado') {
            $flujo->where('orden', '>', $actual->orden)->each(fn ($paso) => $pasos->push([
                'nombre' => $paso->nombre,
                'fecha' => null,
                'comentario' => null,
                'estado' => 'pendiente',
            ]));
        }

        return $pasos->all();
    }
}