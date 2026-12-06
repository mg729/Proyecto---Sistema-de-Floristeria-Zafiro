<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AutorizacionCaiRequest;
use App\Models\AutorizacionCai;
use App\Models\TipoDocumentoFiscal;
use Illuminate\Http\JsonResponse;

class AutorizacionCaiController extends Controller
{
    public function index(): JsonResponse
    {
        $cais = AutorizacionCai::with('puntoEmision.tienda:id,nombre,codigo_establecimiento')
            ->withCount('facturas')
            ->orderByDesc('fecha_autorizacion')
            ->orderByDesc('id')
            ->get();

        return response()->json($cais->map(fn ($cai) => $this->formato($cai)));
    }

    public function store(AutorizacionCaiRequest $request): JsonResponse
    {
        $cai = AutorizacionCai::create($request->validated() + [
            'tipo_documento_fiscal_id' => TipoDocumentoFiscal::where('codigo', '01')->value('id'),
            'ultimo_correlativo' => $request->integer('rango_inicial') - 1,
            'activo' => true,
        ]);

        return response()->json([
            'mensaje' => 'CAI registrado.',
            'cai' => $this->formato($cai->load('puntoEmision.tienda')->loadCount('facturas')),
        ], 201);
    }

    public function destroy(AutorizacionCai $cai): JsonResponse
    {
        if ($cai->facturas()->exists()) {
            return response()->json(['mensaje' => 'Ese CAI ya tiene facturas y no se puede eliminar. Puedes desactivarlo.'], 422);
        }

        $cai->delete();

        return response()->json(['mensaje' => 'CAI eliminado.']);
    }

    public function estado(AutorizacionCai $cai): JsonResponse
    {
        if (! $cai->activo && in_array($this->estadoActual($cai), ['vencido', 'agotado'], true)) {
            return response()->json(['mensaje' => 'Ese CAI está vencido o agotado. Registra uno nuevo.'], 422);
        }

        $cai->update(['activo' => ! $cai->activo]);

        return response()->json([
            'mensaje' => $cai->activo ? 'CAI activado.' : 'CAI desactivado.',
        ]);
    }

    private function estadoActual(AutorizacionCai $cai): string
    {
        return match (true) {
            $cai->fecha_limite_emision->lt(today()) => 'vencido',
            $cai->ultimo_correlativo >= $cai->rango_final => 'agotado',
            ! $cai->activo => 'inactivo',
            $cai->fecha_autorizacion->gt(today()) => 'pendiente',
            default => 'vigente',
        };
    }

    private function formato(AutorizacionCai $cai): array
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
            'estado' => $this->estadoActual($cai),
            'puede_eliminar' => $cai->facturas_count === 0,
        ];
    }
}