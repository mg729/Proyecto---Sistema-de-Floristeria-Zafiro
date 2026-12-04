<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FotoPerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'foto' => ['required', 'file'],
        ];
    }

    public function messages(): array
    {
        return [
            'foto.required' => 'Elige una foto.',
            'foto.file' => 'La foto no se pudo subir. Intenta con otra.',
        ];
    }
}