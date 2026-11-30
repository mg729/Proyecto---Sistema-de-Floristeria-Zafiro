<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ZonaRequest extends FormRequest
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
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('zonas', 'nombre')->ignore($this->route('zona')),
            ],
            'municipio_id' => ['required', 'exists:municipios,id'],
            'tienda_id' => ['required', 'exists:tiendas,id'],
            'costo_envio' => ['required', 'numeric', 'min:0'],
            'activo' => ['required', 'boolean'],
        ];
    }
}
