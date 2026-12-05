<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProveedorRequest;
use App\Models\Proveedor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProveedorController extends Controller
{
    public function pantalla(): View
    {
        return view('admin.proveedores.index');
    }

    public function index(Request $request): JsonResponse
    {
        $buscar = trim((string) $request->query('buscar'));

        $proveedores = Proveedor::query()
            ->when($buscar !== '', function ($consulta) use ($buscar) {
                $patron = '%'.addcslashes($buscar, '%_\\').'%';
                $consulta->where(function ($q) use ($patron) {
                    $q->where('nombre', 'like', $patron)
                        ->orWhere('rtn', 'like', $patron)
                        ->orWhere('contacto', 'like', $patron)
                        ->orWhere('correo', 'like', $patron)
                        ->orWhere('telefono', 'like', $patron);
                });
            })
            ->when($request->filled('activo'), fn ($consulta) => $consulta->where('activo', $request->boolean('activo')))
            ->orderBy('nombre')
            ->paginate(10);

        return response()->json([
            'proveedores' => $proveedores->getCollection()->map(fn (Proveedor $proveedor) => $this->formato($proveedor)),
            'pagina' => $proveedores->currentPage(),
            'ultima_pagina' => $proveedores->lastPage(),
            'total' => $proveedores->total(),
        ]);
    }

    public function show(Proveedor $proveedor): JsonResponse
    {
        return response()->json($this->formato($proveedor));
    }

    public function store(ProveedorRequest $request): JsonResponse
    {
        $proveedor = Proveedor::create($request->validated());

        return response()->json([
            'mensaje' => 'Proveedor registrado.',
            'proveedor' => $this->formato($proveedor),
        ], 201);
    }

    public function update(ProveedorRequest $request, Proveedor $proveedor): JsonResponse
    {
        $proveedor->update($request->validated());

        return response()->json([
            'mensaje' => 'Proveedor actualizado.',
            'proveedor' => $this->formato($proveedor->fresh()),
        ]);
    }

    public function estado(Proveedor $proveedor): JsonResponse
    {
        $proveedor->update(['activo' => ! $proveedor->activo]);

        return response()->json([
            'mensaje' => $proveedor->activo ? 'Proveedor activado.' : 'Proveedor desactivado. Sus compras se conservan.',
            'proveedor' => $this->formato($proveedor->fresh()),
        ]);
    }

    private function formato(Proveedor $proveedor): array
    {
        return [
            'id' => $proveedor->id,
            'nombre' => $proveedor->nombre,
            'rtn' => $proveedor->rtn,
            'contacto' => $proveedor->contacto,
            'telefono' => $proveedor->telefono,
            'correo' => $proveedor->correo,
            'direccion' => $proveedor->direccion,
            'activo' => (bool) $proveedor->activo,
        ];
    }
}
