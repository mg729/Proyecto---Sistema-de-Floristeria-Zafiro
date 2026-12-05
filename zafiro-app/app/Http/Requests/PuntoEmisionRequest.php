<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PuntoEmisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $descripcion = ['required', 'string', 'max:100'];

        if ($this->route('punto')) {
            return ['descripcion' => $descripcion];
        }

        return [
            'tienda_id' => ['required', 'exists:tiendas,id'],
            'codigo' => ['required', 'digits:3', Rule::unique('puntos_emision', 'codigo')->where('tienda_id', $this->input('tienda_id'))],
            'descripcion' => $descripcion,
        ];
    }

    public function messages(): array
    {
        return [
            'tienda_id.required' => 'Elige la sucursal.',
            'tienda_id.exists' => 'La sucursal elegida no existe.',
            'codigo.required' => 'Escribe el código del punto.',
            'codigo.digits' => 'El código debe tener 3 dígitos, por ejemplo 001.',
            'codigo.unique' => 'Esa sucursal ya tiene un punto con ese código.',
            'descripcion.required' => 'Escribe una descripción, por ejemplo Caja principal.',
            'descripcion.max' => 'La descripción no puede pasar de 100 caracteres.',
        ];
    }
}