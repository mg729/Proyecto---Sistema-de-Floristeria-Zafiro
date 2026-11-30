<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlantillaTarjetaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ocasion_id' => ['nullable', 'exists:ocasiones,id'],
            'nombre' => ['required', 'string', 'max:80',
                         Rule::unique('plantillas_tarjeta', 'nombre')->ignore($this->route('plantilla'))],
            'fuente' => ['required', 'string', 'max:60'],
            'color_texto' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'activo' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe una plantilla con ese nombre.',
            'color_texto.regex' => 'El color debe tener el formato #RRGGBB.',
        ];
    }
}