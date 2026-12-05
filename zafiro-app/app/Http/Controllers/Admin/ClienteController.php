<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiltroClienteRequest;
use App\Models\Cliente;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ClienteController extends Controller
{
    private const PEDIDOS_FRECUENTE = 3;

    public function vista(): View
    {
        return view('admin.clientes.index');
    }

    public function index(FiltroClienteRequest $request): JsonResponse
    {
        $filtros = $request->validated();
        $buscar = trim($filtros['buscar'] ?? '');

        $clientes = Cliente::with('user')
            ->whereHas('user')
            ->withCount(['pedidos' => fn ($pedido) => $pedido->whereHas('estado', fn ($estado) => $estado->where('slug', '!=', 'cancelado'))])
            ->withSum(['pedidos as total_comprado' => fn ($pedido) => $pedido->whereHas('factura', fn ($factura) => $factura->where('estado', 'emitida'))], 'total')
            ->when($buscar !== '', function ($q) use ($buscar) {
                foreach (array_slice(preg_split('/\s+/', $buscar), 0, 4) as $palabra) {
                    $patron = '%' . addcslashes($palabra, '%_\\') . '%';

                    $q->where(function ($c) use ($patron) {
                        $c->where('rtn', 'like', $patron)
                            ->orWhereHas('user', fn ($usuario) => $usuario->where(function ($u) use ($patron) {
                                $u->where('nombre', 'like', $patron)
                                    ->orWhere('apellido', 'like', $patron)
                                    ->orWhere('email', 'like', $patron)
                                    ->orWhere('telefono', 'like', $patron);
                            }));
                    });
                }
            })
            ->when(isset($filtros['activo']), fn ($q) => $q->whereHas('user', fn ($usuario) => $usuario->where('activo', (bool) $filtros['activo'])))
            ->when(
                ($filtros['orden'] ?? '') === 'frecuentes',
                fn ($q) => $q->orderByDesc('pedidos_count')->orderByDesc('total_comprado'),
                fn ($q) => $q->orderByDesc('id')
            )
            ->paginate(10);

        return response()->json([
            'clientes' => $clientes->getCollection()->map(fn (Cliente $cliente) => $this->formato($cliente)),
            'pagina' => $clientes->currentPage(),
            'ultima_pagina' => $clientes->lastPage(),
            'total' => $clientes->total(),
        ]);
    }

    public function estado(Cliente $cliente): JsonResponse
    {
        $usuario = $cliente->user;
        $usuario->update(['activo' => ! $usuario->activo]);

        return response()->json([
            'mensaje' => $usuario->activo
                ? "{$usuario->nombre} {$usuario->apellido} puede volver a iniciar sesión."
                : "{$usuario->nombre} {$usuario->apellido} ya no puede iniciar sesión. Sus pedidos y facturas se conservan.",
        ]);
    }

    private function formato(Cliente $cliente): array
    {
        return [
            'id' => $cliente->id,
            'nombre' => $cliente->user->nombre,
            'apellido' => $cliente->user->apellido,
            'email' => $cliente->user->email,
            'telefono' => $cliente->user->telefono,
            'foto' => $cliente->user->foto_perfil ? asset('storage/' . $cliente->user->foto_perfil) : null,
            'rtn' => $cliente->rtn,
            'registrado' => $cliente->created_at->format('d/m/Y'),
            'pedidos' => $cliente->pedidos_count,
            'total_comprado' => (float) $cliente->total_comprado,
            'frecuente' => $cliente->pedidos_count >= self::PEDIDOS_FRECUENTE,
            'activo' => (bool) $cliente->user->activo,
        ];
    }
}