<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CarritoItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
            'tienda_id' => ['sometimes', 'exists:tiendas,id'],
            'variante_arreglo_id' => ['nullable', 'exists:variantes_arreglo,id', 'required_without:diseno_personalizado_id', 'prohibits:diseno_personalizado_id'],
            'diseno_personalizado_id' => ['nullable', 'exists:disenos_personalizados,id', 'required_without:variante_arreglo_id', 'prohibits:variante_arreglo_id'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }
}
