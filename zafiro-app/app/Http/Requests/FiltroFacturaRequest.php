<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FiltroFacturaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:60'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'tienda_id' => ['nullable', 'integer', 'exists:tiendas,id'],
            'estado' => ['nullable', 'in:emitida,anulada'],
        ];
    }

    public function messages(): array
    {
        return [
            'buscar.max' => 'La búsqueda no puede pasar de 60 caracteres.',
            'desde.date' => 'La fecha inicial no es válida.',
            'hasta.date' => 'La fecha final no es válida.',
            'hasta.after_or_equal' => 'La fecha final no puede ser antes de la inicial.',
            'tienda_id.exists' => 'La sucursal elegida no existe.',
            'estado.in' => 'El estado elegido no es válido.',
        ];
    }
}