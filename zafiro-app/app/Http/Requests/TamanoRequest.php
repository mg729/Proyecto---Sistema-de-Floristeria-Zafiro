<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TamanoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tamano = $this->route('tamano');

        return [
            'nombre' => ['required', 'string', 'max:30', Rule::unique('tamanos', 'nombre')->ignore($tamano?->id)],
            'orden' => ['nullable', 'integer', 'min:0', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre del tamaño.',
            'nombre.max' => 'El nombre no puede pasar de 30 caracteres.',
            'nombre.unique' => 'Ya existe un tamaño con este nombre.',
            'orden.integer' => 'El orden debe ser un número entero.',
            'orden.min' => 'El orden no puede ser negativo.',
            'orden.max' => 'El orden no puede ser mayor a 255.',
            'descripcion.max' => 'La descripción no puede pasar de 255 caracteres.',
        ];
    }
}
