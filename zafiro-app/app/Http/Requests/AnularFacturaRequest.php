<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnularFacturaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'min:10', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.required' => 'Escribe el motivo de la anulación.',
            'motivo.min' => 'Explica el motivo con al menos 10 caracteres.',
            'motivo.max' => 'El motivo no puede pasar de 255 caracteres.',
        ];
    }
}