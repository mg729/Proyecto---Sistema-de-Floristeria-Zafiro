<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::in(['domicilio', 'retiro_tienda'])],
            'zona_id' => ['required_if:tipo,domicilio', 'nullable', 'exists:zonas,id'],
            'direccion_entrega' => ['required_if:tipo,domicilio', 'nullable', 'string', 'max:255'],
            'referencias' => ['nullable', 'string', 'max:255'],
            'nombre_destinatario' => ['required', 'string', 'max:120'],
            'telefono_destinatario' => ['required', 'regex:/^[2389][0-9]{7}$/'],
            'fecha_entrega' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'turno_entrega_id' => ['required', 'exists:turnos_entrega,id'],
            'es_sorpresa' => ['sometimes', 'boolean'],
            'notas_cliente' => ['nullable', 'string', 'max:500'],
            'guardar_direccion' => ['sometimes', 'boolean'],
            'alias_direccion' => ['nullable', 'string', 'max:50'],

            'rtn' => ['nullable', 'digits:14'],
            'nombre_facturacion' => ['nullable', 'string', 'max:150'],

        ];
    }

    public function messages(): array
    {
        return [
            'tipo.required' => 'Escoge si es a domicilio o retiro en tienda.',
            'zona_id.required_if' => 'Escoge la zona de entrega.',
            'direccion_entrega.required_if' => 'Escribe la dirección de entrega.',
            'fecha_entrega.after_or_equal' => 'La fecha de entrega no puede ser anterior a hoy.',
            'nombre_destinatario.required' => 'Escribe el nombre de quien recibe.',
            'telefono_destinatario.required' => 'Escribe el teléfono de contacto.',
            'telefono_destinatario.regex' => 'El teléfono debe tener 8 dígitos y empezar con 2, 3, 8 o 9.',
            'fecha_entrega.required' => 'Escoge la fecha de entrega.',
            'fecha_entrega.date_format' => 'La fecha de entrega no es válida.',
            'turno_entrega_id.required' => 'Escoge el turno de entrega.',
            'rtn.digits' => 'El RTN debe tener 14 dígitos.',
        ];
    }
}
