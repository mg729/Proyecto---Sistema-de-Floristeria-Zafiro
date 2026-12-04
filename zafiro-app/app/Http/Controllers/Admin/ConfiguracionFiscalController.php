<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AutorizacionCaiRequest;
use App\Http\Requests\EmpresaRequest;
use App\Http\Requests\PuntoEmisionRequest;
use App\Models\AutorizacionCai;
use App\Models\Empresa;
use App\Models\PuntoEmision;
use App\Models\Tienda;
use App\Models\TipoDocumentoFiscal;
use App\Services\AlmacenamientoSeguroService;
use Illuminate\Http\JsonResponse;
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

    public function actualizarEmpresa(EmpresaRequest $request, AlmacenamientoSeguroService $almacenamiento): JsonResponse
    {
        $empresa = Empresa::firstOrFail();
        $datos = $request->safe()->except('logo');
        $logoAnterior = null;

        if ($request->hasFile('logo')) {
            $logoAnterior = $empresa->logo;
            $datos['logo'] = $almacenamiento->guardarImagen($request->file('logo'), 'empresa', 'logo');
        }

        $empresa->update($datos);
        $almacenamiento->eliminar($logoAnterior);

        return response()->json([
            'mensaje' => 'Datos de la empresa guardados.',
            'logo' => $empresa->logo ? asset('storage/' . $empresa->logo) : null,
        ]);
    }

    public function eliminarLogo(AlmacenamientoSeguroService $almacenamiento): JsonResponse
    {
        $empresa = Empresa::firstOrFail();
        $almacenamiento->eliminar($empresa->logo);
        $empresa->update(['logo' => null]);

        return response()->json(['mensaje' => 'Logo eliminado.']);
    }

    public function puntos(): JsonResponse
    {
        $puntos = PuntoEmision::with('tienda:id,nombre,codigo_establecimiento')
            ->orderBy('tienda_id')
            ->orderBy('codigo')
            ->get();

        return response()->json($puntos->map(fn ($punto) => $this->formatoPunto($punto)));
    }

    public function guardarPunto(PuntoEmisionRequest $request): JsonResponse
    {
        $punto = PuntoEmision::create($request->validated() + ['activo' => true]);

        return response()->json([
            'mensaje' => 'Punto de emisión registrado.',
            'punto' => $this->formatoPunto($punto->load('tienda')),
        ], 201);
    }

    public function actualizarPunto(PuntoEmisionRequest $request, PuntoEmision $punto): JsonResponse
    {
        $punto->update($request->validated());

        return response()->json([
            'mensaje' => 'Punto de emisión actualizado.',
            'punto' => $this->formatoPunto($punto->load('tienda')),
        ]);
    }

    public function cambiarEstadoPunto(PuntoEmision $punto): JsonResponse
    {
        $punto->update(['activo' => ! $punto->activo]);

        return response()->json([
            'mensaje' => $punto->activo ? 'Punto de emisión activado.' : 'Punto de emisión desactivado. Sus CAI ya no se usan para facturar.',
        ]);
    }

    public function cais(): JsonResponse
    {
        $cais = AutorizacionCai::with('puntoEmision.tienda:id,nombre,codigo_establecimiento')
            ->withCount('facturas')
            ->orderByDesc('fecha_autorizacion')
            ->orderByDesc('id')
            ->get();

        return response()->json($cais->map(fn ($cai) => $this->formatoCai($cai)));
    }

    public function guardarCai(AutorizacionCaiRequest $request): JsonResponse
    {
        $cai = AutorizacionCai::create($request->validated() + [
            'tipo_documento_fiscal_id' => TipoDocumentoFiscal::where('codigo', '01')->value('id'),
            'ultimo_correlativo' => $request->integer('rango_inicial') - 1,
            'activo' => true,
        ]);

        return response()->json([
            'mensaje' => 'CAI registrado.',
            'cai' => $this->formatoCai($cai->load('puntoEmision.tienda')->loadCount('facturas')),
        ], 201);
    }

    public function cambiarEstadoCai(AutorizacionCai $cai): JsonResponse
    {
        if (! $cai->activo && in_array($this->estadoCai($cai), ['vencido', 'agotado'], true)) {
            return response()->json(['mensaje' => 'Ese CAI está vencido o agotado. Registra uno nuevo.'], 422);
        }

        $cai->update(['activo' => ! $cai->activo]);

        return response()->json([
            'mensaje' => $cai->activo ? 'CAI activado.' : 'CAI desactivado.',
        ]);
    }

    public function eliminarCai(AutorizacionCai $cai): JsonResponse
    {
        if ($cai->facturas()->exists()) {
            return response()->json(['mensaje' => 'Ese CAI ya tiene facturas y no se puede eliminar. Puedes desactivarlo.'], 422);
        }

        $cai->delete();

        return response()->json(['mensaje' => 'CAI eliminado.']);
    }

    private function estadoCai(AutorizacionCai $cai): string
    {
        return match (true) {
            $cai->fecha_limite_emision->lt(today()) => 'vencido',
            $cai->ultimo_correlativo >= $cai->rango_final => 'agotado',
            ! $cai->activo => 'inactivo',
            $cai->fecha_autorizacion->gt(today()) => 'pendiente',
            default => 'vigente',
        };
    }

    private function formatoPunto(PuntoEmision $punto): array
    {
        return [
            'id' => $punto->id,
            'tienda_id' => $punto->tienda_id,
            'tienda' => $punto->tienda->nombre,
            'prefijo' => "{$punto->tienda->codigo_establecimiento}-{$punto->codigo}",
            'codigo' => $punto->codigo,
            'descripcion' => $punto->descripcion,
            'activo' => (bool) $punto->activo,
        ];
    }

    private function formatoCai(AutorizacionCai $cai): array
    {
        $usados = max(0, $cai->ultimo_correlativo - $cai->rango_inicial + 1);
        $total = $cai->rango_final - $cai->rango_inicial + 1;

        return [
            'id' => $cai->id,
            'cai' => $cai->cai,
            'tienda' => $cai->puntoEmision->tienda->nombre,
            'prefijo' => "{$cai->puntoEmision->tienda->codigo_establecimiento}-{$cai->puntoEmision->codigo}",
            'punto' => $cai->puntoEmision->descripcion,
            'rango_inicial' => $cai->rango_inicial,
            'rango_final' => $cai->rango_final,
            'usados' => $usados,
            'disponibles' => $total - $usados,
            'porcentaje' => (int) round($usados * 100 / $total),
            'fecha_autorizacion' => $cai->fecha_autorizacion->format('d/m/Y'),
            'fecha_limite_emision' => $cai->fecha_limite_emision->format('d/m/Y'),
            'activo' => (bool) $cai->activo,
            'estado' => $this->estadoCai($cai),
            'puede_eliminar' => $cai->facturas_count === 0,
        ];
    }
}