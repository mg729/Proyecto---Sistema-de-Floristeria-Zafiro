<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\Tienda;
use Illuminate\View\View;

class ConfiguracionFiscalController extends Controller
{
    public function index(): View
    {
        return view('admin.configuracion-fiscal.index', [
            'empresa' => Empresa::firstOrFail(),
            'tiendas' => Tienda::orderBy('nombre')->get(['id', 'nombre', 'codigo_establecimiento']),
        ]);
    }
}