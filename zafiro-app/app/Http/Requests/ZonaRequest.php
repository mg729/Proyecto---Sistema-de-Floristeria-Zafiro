<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ZonaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // El nombre se puede repetir en otro municipio, pero no dentro del mismo
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('zonas', 'nombre')
                    ->where('municipio_id', $this->input('municipio_id'))
                    ->ignore($this->route('zona')),
            ],
            'municipio_id' => ['required', 'exists:municipios,id'],
            'tienda_id' => ['required', 'exists:tiendas,id'],
            'costo' => ['required', 'numeric', 'min:0', 'max:99999'],
            'tiempo_estimado_min' => ['required', 'integer', 'min:1', 'max:600'],
            'activo' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe una zona con ese nombre en ese municipio.',
        ];
    }
}
