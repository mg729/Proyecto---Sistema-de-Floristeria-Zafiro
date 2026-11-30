<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DireccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'alias' => ['required', 'string', 'max:50'],
            'zona_id' => ['required', Rule::exists('tarifas_envio', 'zona_id')->where('activo', true)],
            'nombre_contacto' => ['required', 'string', 'max:120'],
            'telefono_contacto' => ['required', 'regex:/^[2389][0-9]{7}$/'],
            'direccion_exacta' => ['required', 'string', 'max:255'],
            'referencias' => ['nullable', 'string', 'max:255'],
            'es_principal' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'alias.required' => 'Ponle un nombre a la dirección, por ejemplo Casa u Oficina.',
            'alias.max' => 'El nombre de la dirección no puede pasar de 50 caracteres.',
            'zona_id.required' => 'Elige la colonia o zona.',
            'zona_id.exists' => 'Por ahora no hacemos entregas en esa zona.',
            'nombre_contacto.required' => 'Escribe quién recibe en esta dirección.',
            'nombre_contacto.max' => 'El nombre de quien recibe no puede pasar de 120 caracteres.',
            'telefono_contacto.required' => 'Escribe el teléfono de quien recibe.',
            'telefono_contacto.regex' => 'El teléfono debe tener 8 dígitos y empezar con 2, 3, 8 o 9.',
            'direccion_exacta.required' => 'Escribe la dirección exacta.',
            'direccion_exacta.max' => 'La dirección no puede pasar de 255 caracteres.',
            'referencias.max' => 'Las referencias no pueden pasar de 255 caracteres.',
        ];
    }
}