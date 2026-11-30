<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class Modelo3dRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'tipo_geometria' => ['required', Rule::in(['procedural', 'glb']), function ($atributo, $valor, $fallar) {
                $modelo = $this->route('modelo3d');
                if ($valor === 'glb' && ! $modelo?->archivo) {
                    $fallar('Los modelos .glb se suben en el Avance 3. Por ahora use "procedural".');
                }
            }],
            'clave_procedural' => ['required_if:tipo_geometria,procedural', 'nullable', 'string', 'max:50'],
            'escala' => ['required', 'numeric', 'gt:0', 'max:999.99'],
            'altura_cm' => ['nullable', 'numeric', 'gt:0', 'max:9999.99'],
            'activo' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'clave_procedural.required_if' => 'Un modelo procedural necesita su clave.',
        ];
    }
}