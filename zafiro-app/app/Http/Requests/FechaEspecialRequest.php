<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FechaEspecialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   
    }

    public function rules(): array
    {
        return [
            'ocasion_id' => ['nullable', 'exists:ocasiones,id'],
            'titulo' => ['required', 'string', 'max:120'],
            'nombre_persona' => ['required', 'string', 'max:120'],
            'fecha' => ['required', 'date'],
            'es_anual' => ['required', 'boolean'],
            'dias_anticipacion' => ['required', 'integer', 'min:0', 'max:255'],
            'notas' => ['nullable', 'string', 'max:255'],
            'activo' => ['required', 'boolean'],
        ];
    }
}