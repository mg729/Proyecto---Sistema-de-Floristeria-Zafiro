<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// I5 - Datos para registrar una compra de insumos (queda en borrador hasta recibirla)
class CompraInsumoRequest extends FormRequest
{
    use MensajesValidacion { messages as mensajesBase; }

    public function authorize(): bool
    {
        return true;   // el permiso ya lo revisa el middleware rol:admin
    }

    public function rules(): array
    {
        return [
            'tienda_id' => ['required', 'integer', 'exists:tiendas,id'],
            'proveedor_id' => ['required', 'integer', 'exists:proveedores,id'],
            'numero_documento' => ['nullable', 'string', 'max:40'],
            'fecha_compra' => ['required', 'date', 'before_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:255'],
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.insumo_id' => ['required', 'integer', 'distinct', 'exists:insumos,id'],
            'lineas.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'lineas.*.costo_unitario' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return $this->mensajesBase() + [
            'lineas.required' => 'Agregue al menos un insumo.',
            'lineas.*.insumo_id.distinct' => 'Ese insumo ya está en otra línea.',
            'gt' => 'Debe ser mayor que 0.',
            'date' => 'Fecha no válida.',
            'before_or_equal' => 'La fecha no puede ser futura.',
        ];
    }
}
