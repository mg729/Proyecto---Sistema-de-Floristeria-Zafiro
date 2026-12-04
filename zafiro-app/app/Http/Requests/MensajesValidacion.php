<?php

namespace App\Http\Requests;

// I5: Mensajes de validación en Español para los formularios
trait MensajesValidacion
{
    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'string' => 'Debe ser un texto.',
            'max' => 'No puede pasar de :max.',
            'min' => 'Debe ser al menos :min.',
            'numeric' => 'Debe ser un número.',
            'integer' => 'Debe ser un número entero.',
            'boolean' => 'Valor no válido.',
            'between' => 'Debe estar entre :min y :max.',
            'exists' => 'Seleccione una opción válida.',
            'unique' => 'Ya existe un registro con este valor.',
            'regex' => 'El formato no es válido.',
            'gte' => 'Debe ser mayor o igual que la capacidad mínima.',
            'file' => 'Debe ser un archivo.',
        ];
    }
}
