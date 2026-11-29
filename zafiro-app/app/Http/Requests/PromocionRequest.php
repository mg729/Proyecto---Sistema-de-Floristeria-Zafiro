<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PromocionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   
    }

    public function rules(): array
    {
        $maxValor = $this->input('tipo_descuento') === 'porcentaje' ? 'max:100' : 'max:99999999.99';

        return [
            'tienda_id' => ['nullable', 'exists:tiendas,id'],
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'tipo_descuento' => ['required', Rule::in(['porcentaje', 'monto_fijo'])],
            'valor' => ['required', 'numeric', 'gt:0', $maxValor],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after:fecha_inicio'],
            'ocasion_id' => ['nullable', 'exists:ocasiones,id', 'required_without:arreglos', 'prohibits:arreglos'],
            'arreglos' => ['nullable', 'array', 'min:1', 'required_without:ocasion_id'],
            'arreglos.*' => ['integer', 'exists:arreglos,id'],
            'activo' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'ocasion_id.required_without' => 'Elija una ocasión o al menos un arreglo.',
            'arreglos.required_without' => 'Elija una ocasión o al menos un arreglo.',
            'ocasion_id.prohibits' => 'Elija una ocasión o arreglos, no los dos.',
            'fecha_fin.after' => 'La fecha de fin debe ser posterior a la de inicio.',
            'valor.max' => 'El porcentaje no puede ser mayor que 100.',
        ];
    }
}