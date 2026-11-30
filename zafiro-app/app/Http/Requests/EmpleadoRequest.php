<?php

namespace App\Http\Requests;

use App\Models\Rol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EmpleadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $empleado = $this->route('empleado');
        $esNuevo = $empleado === null;

        return [
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($empleado?->user_id)],
            'telefono' => ['required', 'regex:/^[2389][0-9]{7}$/'],
            'numero_identidad' => ['required', 'digits:13', Rule::unique('empleados', 'numero_identidad')->ignore($empleado?->id)],
            'rol_id' => ['required', 'exists:roles,id'],
            'tienda_id' => ['nullable', 'exists:tiendas,id'],
            'fecha_contratacion' => ['required', 'date', 'before_or_equal:today'],
            'password' => [$esNuevo ? 'required' : 'nullable', 'string', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $rol = Rol::find($this->input('rol_id'));

                if ($rol && $rol->slug !== 'admin' && ! $this->filled('tienda_id')) {
                    $validator->errors()->add('tienda_id', 'Elige la sucursal donde trabajará.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre.',
            'nombre.max' => 'El nombre no puede pasar de 80 caracteres.',
            'apellido.required' => 'Escribe el apellido.',
            'apellido.max' => 'El apellido no puede pasar de 80 caracteres.',
            'email.required' => 'Escribe el correo.',
            'email.email' => 'El correo no tiene un formato válido.',
            'email.max' => 'El correo no puede pasar de 150 caracteres.',
            'email.unique' => 'Ya existe una cuenta con este correo.',
            'telefono.required' => 'Escribe el teléfono.',
            'telefono.regex' => 'El teléfono debe tener 8 dígitos y empezar con 2, 3, 8 o 9.',
            'numero_identidad.required' => 'Escribe el número de identidad.',
            'numero_identidad.digits' => 'La identidad debe tener 13 dígitos, sin guiones.',
            'numero_identidad.unique' => 'Ya existe un empleado con esta identidad.',
            'rol_id.required' => 'Elige el rol.',
            'rol_id.exists' => 'El rol elegido no existe.',
            'tienda_id.exists' => 'La sucursal elegida no existe.',
            'fecha_contratacion.required' => 'Escribe la fecha de contratación.',
            'fecha_contratacion.date' => 'La fecha de contratación no es válida.',
            'fecha_contratacion.before_or_equal' => 'La fecha de contratación no puede ser futura.',
            'password.required' => 'Escribe una contraseña temporal.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.regex' => 'La contraseña debe tener letras y números.',
        ];
    }
}