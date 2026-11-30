<?php

namespace App\Http\Controllers;

use App\Models\Insumo;
use Illuminate\Support\Facades\Storage;

class CreadorController extends Controller
{
    
    public function catalogo()
    {
        $insumos = Insumo::query()
            ->where('activo', true)
            ->where('visible_en_creador', true)
            ->whereHas('categoria', fn ($q) => $q->whereBetween('paso_creador', [1, 4]))
            ->with([
                'categoria:id,nombre,slug,paso_creador',
                'modelo3d:id,nombre,tipo_geometria,clave_procedural,archivo,escala,altura_cm',
            ])
            ->orderBy('nombre')
            ->get()
            ->map(fn (Insumo $insumo) => [
                'id' => $insumo->id,
                'sku' => $insumo->sku,
                'nombre' => $insumo->nombre,
                'color_nombre' => $insumo->color_nombre,
                'color_hex' => $insumo->color_hex,
                'precio' => (float) $insumo->precio_componente,
                'max_por_diseno' => $insumo->max_por_diseno,
                'imagen' => $insumo->imagen ? Storage::disk('public')->url($insumo->imagen) : null,
                'paso' => $insumo->categoria->paso_creador,
                'categoria' => $insumo->categoria->slug,
                'modelo' => $insumo->modelo3d,
            ]);

        return response()->json(['datos' => [
            'bases' => $insumos->where('paso', 1)->values(),         // paso 1
            'flores' => $insumos->where('paso', 2)->values(),        // paso 2
            'follajes' => $insumos->where('paso', 3)->values(),      // paso 3
            'complementos' => $insumos->where('paso', 4)->values(),  // paso 4
        ]]);
    }
}