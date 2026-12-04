<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FiltroPedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:60'],
            'estado' => ['nullable', 'in:en_curso,entregado,cancelado'],
            'periodo' => ['nullable', 'in:30,90,365'],
        ];
    }

    public function messages(): array
    {
        return [
            'buscar.max' => 'La búsqueda no puede pasar de 60 caracteres.',
            'estado.in' => 'El estado elegido no es válido.',
            'periodo.in' => 'El periodo elegido no es válido.',
        ];
    }
}