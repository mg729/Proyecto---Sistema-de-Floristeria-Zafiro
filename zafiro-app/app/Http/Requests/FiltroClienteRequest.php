<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FiltroClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:60'],
            'activo' => ['nullable', 'in:0,1'],
            'orden' => ['nullable', 'in:recientes,frecuentes'],
        ];
    }

    public function messages(): array
    {
        return [
            'buscar.max' => 'La búsqueda no puede pasar de 60 caracteres.',
            'activo.in' => 'El estado elegido no es válido.',
            'orden.in' => 'El orden elegido no es válido.',
        ];
    }
}