<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CuponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;  
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('codigo')) {
            $this->merge(['codigo' => strtoupper(trim((string) $this->input('codigo')))]);
        }
    }

    public function rules(): array
    {
        $maxValor = $this->input('tipo_descuento') === 'porcentaje' ? 'max:100' : 'max:99999999.99';

        return [
            'tienda_id' => ['nullable', 'exists:tiendas,id'],
            'codigo' => ['required', 'string', 'max:30', Rule::unique('cupones', 'codigo')->ignore($this->route('cupon'))],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'tipo_descuento' => ['required', Rule::in(['porcentaje', 'monto_fijo'])],
            'valor' => ['required', 'numeric', 'gt:0', $maxValor],
            'monto_minimo' => ['required', 'numeric', 'min:0'],
            'usos_maximos' => ['nullable', 'integer', 'min:1'],
            'usos_por_cliente' => ['required', 'integer', 'min:1', 'max:65535'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after:fecha_inicio'],
            'activo' => ['required', 'boolean'],
        ];
    }
}