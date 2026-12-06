<?php

namespace App\Http\Requests;

use App\Models\MetodoPago;
use Illuminate\Foundation\Http\FormRequest;

class PagarPedidoRequest extends FormRequest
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
            'metodo_pago_id' => ['required', 'exists:metodos_pago,id'],
            'tarjeta_numero' => $esTarjeta ? ['required', 'regex:/^[0-9 ]{13,23}$/'] : ['nullable'],
            'tarjeta_vence' => $esTarjeta ? ['required', 'regex:/^(0[1-9]|1[0-2])\/[0-9]{2}$/'] : ['nullable'],
            'tarjeta_cvv' => $esTarjeta ? ['required', 'digits_between:3,4'] : ['nullable'],
            'comprobante' => $pideComprobante
                ? ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096']
                : ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'metodo_pago_id.required' => 'Escoge un método de pago.',
            'tarjeta_numero.required' => 'Escribe el número de la tarjeta.',
            'tarjeta_numero.regex' => 'El número de la tarjeta no es válido.',
            'tarjeta_vence.required' => 'Escribe el vencimiento de la tarjeta.',
            'tarjeta_vence.regex' => 'Escribe el vencimiento como MM/AA.',
            'tarjeta_cvv.required' => 'Escribe el código de seguridad.',
            'tarjeta_cvv.digits_between' => 'El código de seguridad debe tener 3 o 4 dígitos.',
            'comprobante.required' => 'Sube el comprobante de la transferencia.',
            'comprobante.file' => 'El comprobante debe ser un archivo.',
            'comprobante.mimes' => 'El comprobante debe ser una imagen JPG, PNG o WEBP.',
            'comprobante.max' => 'El comprobante no puede pesar más de 4 MB.',
        ];
    }
}