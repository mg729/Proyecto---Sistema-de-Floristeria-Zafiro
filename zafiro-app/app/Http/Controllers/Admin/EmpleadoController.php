<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmpleadoRequest;
use App\Models\Empleado;
use App\Models\Rol;
use App\Models\Tienda;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmpleadoController extends Controller
{
    public function index(): View
    {
        return view('admin.empleados.index', [
            'roles' => Rol::orderBy('nombre')->get(['id', 'nombre', 'slug']),
            'tiendas' => Tienda::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function listar(Request $request): JsonResponse
    {
        $buscar = trim((string) $request->query('buscar'));

        $empleados = Empleado::with(['user', 'rol', 'tienda'])
            ->when($buscar !== '', function ($consulta) use ($buscar) {
                $consulta->where(function ($condicion) use ($buscar) {
                    $condicion->where('numero_identidad', 'like', "%{$buscar}%")
                        ->orWhereHas('user', function ($usuario) use ($buscar) {
                            $usuario->where('nombre', 'like', "%{$buscar}%")
                                ->orWhere('apellido', 'like', "%{$buscar}%")
                                ->orWhere('email', 'like', "%{$buscar}%");
                        });
                });
            })
            ->when($request->filled('rol_id'), fn ($consulta) => $consulta->where('rol_id', $request->query('rol_id')))
            ->when($request->filled('tienda_id'), fn ($consulta) => $consulta->where('tienda_id', $request->query('tienda_id')))
            ->when($request->filled('activo'), fn ($consulta) => $consulta->where('activo', $request->boolean('activo')))
            ->orderByDesc('id')
            ->paginate(10);

        return response()->json([
            'empleados' => $empleados->getCollection()->map(fn ($empleado) => $this->formato($empleado)),
            'pagina' => $empleados->currentPage(),
            'ultima_pagina' => $empleados->lastPage(),
            'total' => $empleados->total(),
        ]);
    }

    public function mostrar(Empleado $empleado): JsonResponse
    {
        return response()->json($this->formato($empleado->load(['user', 'rol', 'tienda'])));
    }

    public function guardar(EmpleadoRequest $request): JsonResponse
    {
        $empleado = DB::transaction(function () use ($request) {
            $usuario = User::create([
                'nombre' => $request->nombre,
                'apellido' => $request->apellido,
                'email' => $request->email,
                'telefono' => $request->telefono,
                'password' => $request->password,
                'activo' => true,
            ]);

            return Empleado::create([
                'user_id' => $usuario->id,
                'rol_id' => $request->rol_id,
                'tienda_id' => $request->tienda_id,
                'numero_identidad' => $request->numero_identidad,
                'fecha_contratacion' => $request->fecha_contratacion,
                'activo' => true,
            ]);
        });

        return response()->json([
            'mensaje' => 'Empleado registrado.',
            'empleado' => $this->formato($empleado->load(['user', 'rol', 'tienda'])),
        ], 201);
    }

    public function actualizar(EmpleadoRequest $request, Empleado $empleado): JsonResponse
    {
        DB::transaction(function () use ($request, $empleado) {
            $datosUsuario = $request->only(['nombre', 'apellido', 'email', 'telefono']);

            if ($request->filled('password')) {
                $datosUsuario['password'] = $request->password;
            }

            $empleado->user->update($datosUsuario);

            $empleado->update($request->only(['rol_id', 'tienda_id', 'numero_identidad', 'fecha_contratacion']));
        });

        return response()->json([
            'mensaje' => 'Empleado actualizado.',
            'empleado' => $this->formato($empleado->fresh(['user', 'rol', 'tienda'])),
        ]);
    }

    public function cambiarEstado(Request $request, Empleado $empleado): JsonResponse
    {
        if ($empleado->user_id === $request->user()->id) {
            return response()->json(['mensaje' => 'No puedes desactivar tu propia cuenta.'], 422);
        }

        $activo = ! $empleado->activo;

        DB::transaction(function () use ($empleado, $activo) {
            $empleado->update(['activo' => $activo]);
            $empleado->user->update(['activo' => $activo]);
        });

        return response()->json([
            'mensaje' => $activo ? 'Empleado activado.' : 'Empleado desactivado. Ya no puede iniciar sesión.',
            'empleado' => $this->formato($empleado->fresh(['user', 'rol', 'tienda'])),
        ]);
    }

    private function formato(Empleado $empleado): array
    {
        return [
            'id' => $empleado->id,
            'nombre' => $empleado->user->nombre,
            'apellido' => $empleado->user->apellido,
            'email' => $empleado->user->email,
            'telefono' => $empleado->user->telefono,
            'numero_identidad' => $empleado->numero_identidad,
            'rol' => ['id' => $empleado->rol->id, 'nombre' => $empleado->rol->nombre, 'slug' => $empleado->rol->slug],
            'tienda' => $empleado->tienda ? ['id' => $empleado->tienda->id, 'nombre' => $empleado->tienda->nombre] : null,
            'fecha_contratacion' => Carbon::parse($empleado->fecha_contratacion)->format('Y-m-d'),
            'activo' => (bool) $empleado->activo,
        ];
    }
}