<?php

namespace App\Http\Requests;

use App\Models\Empresa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'razon_social' => ['required', 'string', 'max:150'],
            'nombre_comercial' => ['required', 'string', 'max:150'],
            'rtn' => ['required', 'digits:14', Rule::unique('empresas', 'rtn')->ignore(Empresa::value('id'))],
            'correo' => ['nullable', 'email', 'max:150'],
            'telefono' => ['nullable', 'regex:/^[2389][0-9]{7}$/'],
            'direccion_fiscal' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'file'],
        ];
    }

    public function messages(): array
    {
        return [
            'razon_social.required' => 'Escribe la razón social.',
            'razon_social.max' => 'La razón social no puede pasar de 150 caracteres.',
            'nombre_comercial.required' => 'Escribe el nombre comercial.',
            'nombre_comercial.max' => 'El nombre comercial no puede pasar de 150 caracteres.',
            'rtn.required' => 'Escribe el RTN.',
            'rtn.digits' => 'El RTN debe tener 14 dígitos, sin guiones.',
            'rtn.unique' => 'Ese RTN ya está registrado.',
            'correo.email' => 'El correo no tiene un formato válido.',
            'correo.max' => 'El correo no puede pasar de 150 caracteres.',
            'telefono.regex' => 'El teléfono debe tener 8 dígitos y empezar con 2, 3, 8 o 9.',
            'direccion_fiscal.required' => 'Escribe la dirección fiscal.',
            'direccion_fiscal.max' => 'La dirección no puede pasar de 255 caracteres.',
            'logo.file' => 'El logo debe ser una imagen.',
        ];
    }
}