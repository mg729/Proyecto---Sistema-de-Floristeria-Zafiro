<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'telefono' => ['required', 'regex:/^[2389][0-9]{7}$/'],
            'rtn' => ['nullable', 'digits:14'],
            'nombre_facturacion' => ['nullable', 'required_with:rtn', 'string', 'max:150'],
            'fecha_nacimiento' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe tu nombre.',
            'nombre.max' => 'El nombre no puede pasar de 80 caracteres.',
            'apellido.required' => 'Escribe tu apellido.',
            'apellido.max' => 'El apellido no puede pasar de 80 caracteres.',
            'telefono.required' => 'Escribe tu teléfono.',
            'telefono.regex' => 'El teléfono debe tener 8 dígitos y empezar con 2, 3, 8 o 9.',
            'rtn.digits' => 'El RTN debe tener 14 dígitos, sin guiones.',
            'nombre_facturacion.required_with' => 'Escribe el nombre que irá en la factura.',
            'nombre_facturacion.max' => 'El nombre de facturación no puede pasar de 150 caracteres.',
            'fecha_nacimiento.date' => 'La fecha de nacimiento no es válida.',
            'fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'fecha_nacimiento.after' => 'La fecha de nacimiento no es válida.',
        ];
    }
}