<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegistroRequest extends FormRequest
{
    protected $errorBag = 'registro';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'telefono' => ['required', 'regex:/^[2389][0-9]{7}$/'],
            'password' => ['required', 'string', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe tu nombre.',
            'nombre.max' => 'El nombre no puede pasar de 80 caracteres.',
            'apellido.required' => 'Escribe tu apellido.',
            'apellido.max' => 'El apellido no puede pasar de 80 caracteres.',
            'email.required' => 'Escribe tu correo.',
            'email.email' => 'El correo no tiene un formato válido.',
            'email.max' => 'El correo no puede pasar de 150 caracteres.',
            'email.unique' => 'Ya existe una cuenta con este correo.',
            'telefono.required' => 'Escribe tu teléfono para coordinar las entregas.',
            'telefono.regex' => 'El teléfono debe tener 8 dígitos y empezar con 2, 3, 8 o 9.',
            'password.required' => 'Escribe una contraseña.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.regex' => 'La contraseña debe tener letras y números.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ];
    }
}