<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// I5 - Datos para confirmar una entrega (los 4 candados de la foto los aplica AlmacenamientoSeguroService)
class ConfirmarEntregaRequest extends FormRequest
{
    use MensajesValidacion;

    public function authorize(): bool
    {
        return true;   // el permiso ya lo revisan el middleware y el controlador
    }

    public function rules(): array
    {
        return [
            'recibido_por' => ['required', 'string', 'max:120'],
            'foto_evidencia' => ['required', 'file'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ];
    }
}
