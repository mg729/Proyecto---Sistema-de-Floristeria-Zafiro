<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProveedorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $proveedor = $this->route('proveedor');

        return [
            'nombre' => ['required', 'string', 'max:150'],
            'rtn' => ['nullable', 'digits:14', Rule::unique('proveedores', 'rtn')->ignore($proveedor?->id)],
            'contacto' => ['nullable', 'string', 'max:100'],
            'telefono' => ['nullable', 'regex:/^[2389][0-9]{7}$/'],
            'correo' => ['nullable', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre del proveedor.',
            'nombre.max' => 'El nombre no puede pasar de 150 caracteres.',
            'rtn.digits' => 'El RTN debe tener 14 dígitos, sin guiones.',
            'rtn.unique' => 'Ya existe un proveedor con este RTN.',
            'contacto.max' => 'El nombre de contacto no puede pasar de 100 caracteres.',
            'telefono.regex' => 'El teléfono debe tener 8 dígitos y empezar con 2, 3, 8 o 9.',
            'correo.email' => 'El correo no tiene un formato válido.',
            'correo.max' => 'El correo no puede pasar de 150 caracteres.',
            'direccion.max' => 'La dirección no puede pasar de 255 caracteres.',
        ];
    }
}
