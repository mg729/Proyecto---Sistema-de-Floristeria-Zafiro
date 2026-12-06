<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OcasionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $ocasion = $this->route('ocasion');

        return [
            'nombre' => ['required', 'string', 'max:80', Rule::unique('ocasiones', 'nombre')->ignore($ocasion?->id)],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'mes_inicio' => ['nullable', 'integer', 'between:1,12'],
            'mes_fin' => ['nullable', 'integer', 'between:1,12'],
            'color_hex' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $inicio = $this->filled('mes_inicio');
            $fin = $this->filled('mes_fin');
            if ($inicio xor $fin) {
                $validator->errors()->add('mes_inicio', 'Si defines temporada, indica mes de inicio y mes de fin.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre de la ocasión.',
            'nombre.max' => 'El nombre no puede pasar de 80 caracteres.',
            'nombre.unique' => 'Ya existe una ocasión con este nombre.',
            'descripcion.max' => 'La descripción no puede pasar de 1000 caracteres.',
            'mes_inicio.between' => 'El mes de inicio debe estar entre 1 y 12.',
            'mes_fin.between' => 'El mes de fin debe estar entre 1 y 12.',
            'color_hex.regex' => 'El color debe tener formato #RRGGBB.',
            'orden.integer' => 'El orden debe ser un número entero.',
            'orden.min' => 'El orden no puede ser negativo.',
        ];
    }
}
