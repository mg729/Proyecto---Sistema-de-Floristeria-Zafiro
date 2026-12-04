<?php

namespace App\Http\Requests;

use App\Models\MetodoPago;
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
        $metodo = MetodoPago::find($this->input('metodo_pago_id'));
        $esTarjeta = $metodo?->slug === 'tarjeta';
        $pideComprobante = (bool) $metodo?->requiere_comprobante;

        return [
            // Paso 1: entrega
            'tipo' => ['required', Rule::in(['domicilio', 'retiro_tienda'])],
            'zona_id' => ['required_if:tipo,domicilio', 'nullable', 'exists:zonas,id'],
            'direccion_entrega' => ['required_if:tipo,domicilio', 'nullable', 'string', 'max:255'],
            'referencias' => ['nullable', 'string', 'max:255'],
            'nombre_destinatario' => ['required', 'string', 'max:120'],
            'telefono_destinatario' => ['required', 'string', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'fecha_entrega' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'turno_entrega_id' => ['required', 'exists:turnos_entrega,id'],
            'es_sorpresa' => ['sometimes', 'boolean'],
            'notas_cliente' => ['nullable', 'string', 'max:500'],
            'guardar_direccion' => ['sometimes', 'boolean'],
            'alias_direccion' => ['nullable', 'string', 'max:50'],

            'rtn' => ['nullable', 'digits:14'],
            'nombre_facturacion' => ['nullable', 'string', 'max:150'],

            'metodo_pago_id' => ['required', 'exists:metodos_pago,id'],
            'tarjeta_numero' => $esTarjeta ? ['required', 'regex:/^[0-9 ]{13,23}$/'] : ['nullable'],
            'tarjeta_vence' => $esTarjeta ? ['required', 'regex:/^(0[1-9]|1[0-2])\/[0-9]{2}$/'] : ['nullable'],
            'tarjeta_cvv' => $esTarjeta ? ['required', 'digits_between:3,4'] : ['nullable'],
            'comprobante' => $pideComprobante ? ['required', 'file', 'mimes:jpg,jpeg,png', 'max:4096'] : ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'zona_id.required_if' => 'Escoge la zona de entrega.',
            'direccion_entrega.required_if' => 'Escribe la dirección de entrega.',
            'fecha_entrega.after_or_equal' => 'La fecha de entrega no puede ser anterior a hoy.',
            'rtn.digits' => 'El RTN debe tener 14 dígitos.',
            'tarjeta_vence.regex' => 'Escribe el vencimiento como MM/AA.',
            'comprobante.mimes' => 'El comprobante debe ser una imagen JPG o PNG.',
            'comprobante.max' => 'El comprobante no puede pesar más de 4 MB.',
        ];
    }
}
