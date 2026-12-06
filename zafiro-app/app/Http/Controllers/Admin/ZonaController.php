<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ZonaRequest;
use App\Models\Municipio;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use App\Models\Zona;
use Illuminate\Support\Facades\DB;

class ZonaController extends Controller
{
    /** La pantalla (web.php): solo manda lo que necesitan los selects; la tabla se llena por Fetch con index(). */
    public function pantalla()
    {
        return view('admin.zonas.index', [
            'municipios' => Municipio::orderBy('nombre')->get(),
            'tiendas' => Tienda::orderBy('nombre')->get(),
        ]);
    }

    /** La lista en JSON (api.php). */
    public function index()
    {
        return response()->json([
            'datos' => Zona::with(['municipio', 'tarifas.tienda'])->orderBy('nombre')->get(),
        ]);
    }

    public function store(ZonaRequest $request)
    {
        $zona = DB::transaction(fn () => $this->guardar(new Zona(), $request->validated()));

        return response()->json(['mensaje' => 'Zona creada.', 'datos' => $zona], 201);
    }

    public function update(ZonaRequest $request, Zona $zona)
    {
        $zona = DB::transaction(fn () => $this->guardar($zona, $request->validated()));

        return response()->json(['mensaje' => 'Zona actualizada.', 'datos' => $zona]);
    }

    /** No se borra: se desactiva para no romper pedidos y direcciones que ya la usan. */
    public function destroy(Zona $zona)
    {
        $zona->update(['activo' => false]);
        $zona->tarifas()->update(['activo' => false]);

        return response()->json([
            'mensaje' => 'Zona desactivada.',
            'datos' => $zona->load(['municipio', 'tarifas.tienda']),
        ]);
    }

    /** Guarda la zona y su tarifa de envío para la tienda escogida. */
    private function guardar(Zona $zona, array $datos): Zona
    {
        $zona->fill([
            'nombre' => $datos['nombre'],
            'municipio_id' => $datos['municipio_id'],
            'activo' => $datos['activo'],
        ])->save();

        TarifaEnvio::updateOrCreate(
            ['tienda_id' => $datos['tienda_id'], 'zona_id' => $zona->id],
            [
                'costo' => $datos['costo'],
                'tiempo_estimado_min' => $datos['tiempo_estimado_min'],
                'activo' => $datos['activo'],
            ]
        );

        return $zona->load(['municipio', 'tarifas.tienda']);
    }
}
