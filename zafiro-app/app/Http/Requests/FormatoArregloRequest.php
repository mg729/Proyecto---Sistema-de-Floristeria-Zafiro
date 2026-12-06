<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormatoArregloRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $formato = $this->route('formato');

        return [
            'nombre' => ['required', 'string', 'max:80', Rule::unique('formatos_arreglo', 'nombre')->ignore($formato?->id)],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre del formato.',
            'nombre.max' => 'El nombre no puede pasar de 80 caracteres.',
            'nombre.unique' => 'Ya existe un formato con este nombre.',
            'descripcion.max' => 'La descripción no puede pasar de 255 caracteres.',
        ];
    }
}
