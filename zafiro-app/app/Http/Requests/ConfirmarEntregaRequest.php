<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// I5 - Datos para confirmar una entrega (los 4 candados de la foto los aplica AlmacenamientoSeguroService)
class ConfirmarEntregaRequest extends FormRequest
{
    use MensajesValidacion { messages as mensajesBase; }

    public function authorize(): bool
    {
        return true;   // el permiso ya lo revisan el middleware y el controlador
    }

    public function messages(): array
    {
        return $this->mensajesBase() + [
            'foto_evidencia.required' => 'Tome o elija la foto de la entrega.',
            'foto_evidencia.mimes' => 'Solo se permiten imágenes JPG, PNG o WEBP.',
            'foto_evidencia.max' => 'La imagen no puede pesar más de 4 MB.',
            'foto_evidencia.uploaded' => 'La imagen no se pudo subir. Revise que pese menos de 4 MB.',
        ];
    }

    public function rules(): array
    {
        return [
            'recibido_por' => ['required', 'string', 'max:120'],
            'foto_evidencia' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],   // max en KB = 4 MB
            'observaciones' => ['nullable', 'string', 'max:255'],
        ];
    }
}
