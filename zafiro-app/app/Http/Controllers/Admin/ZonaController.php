<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ZonaRequest;
use App\Models\Municipio;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use App\Models\Zona;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ZonaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $zonas = Zona::with(['municipio', 'tarifas.tienda'])->orderBy('nombre')->get();

        if ($request->wantsJson()) {
            return response()->json(['datos' => $zonas]);
        }

        $municipios = Municipio::orderBy('nombre')->get();$tiendas = Tienda::orderBy('nombre')->get();

        return view('admin.zonas.index', compact('zonas', 'municipios', 'tiendas'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ZonaRequest $request)
    {
        $datos =$request->validated();

        $zona = DB::transaction(function () use ($datos) {$zona = Zona::create([
            'nombre' => $datos['nombre'],
            'municipio_id' => $datos['municipio_id'],
            'activo' => $datos['activo'],
        ]);

            TarifaEnvio::updateOrCreate(
                ['tienda_id' => $datos['tienda_id'], 'zona_id' =>$zona->id],
                ['costo_envio' => $datos['costo_envio'], 'activo' =>$datos['activo']]
            );

            return $zona->load(['municipio', 'tarifas.tienda']);
        });

        return response()->json(['mensaje' => 'Zona creada.', 'datos' => $zona], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Zona $zona)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Zona $zona)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ZonaRequest $request, Zona$zona)
    {
        $datos =$request->validated();

        $zona = DB::transaction(function () use ($datos, $zona) {$zona->update([
            'nombre' => $datos['nombre'],
            'municipio_id' => $datos['municipio_id'],
            'activo' => $datos['activo'],
        ]);

            TarifaEnvio::updateOrCreate(
                ['tienda_id' => $datos['tienda_id'], 'zona_id' =>$zona->id],
                ['costo_envio' => $datos['costo_envio'], 'activo' =>$datos['activo']]
            );

            return $zona->load(['municipio', 'tarifas.tienda']);
        });

        return response()->json(['mensaje' => 'Zona actualizada.', 'datos' => $zona]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Zona $zona)
    {
        $zona->update(['activo' => false]);

        return response()->json(['mensaje' => 'Zona desactivada.', 'datos' => $zona]);
    }
}
