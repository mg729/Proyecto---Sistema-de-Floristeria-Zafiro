<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnidadMedidaRequest extends FormRequest
{
    use MensajesValidacion;

    public function authorize(): bool
    {
        return true;   // el permiso ya lo revisa el middleware rol:admin
    }

    public function rules(): array
    {
        $unidad = $this->route('unidad');   // null al crear; el modelo al editar

        return [
            'nombre' => ['required', 'string', 'max:30', Rule::unique('unidades_medida', 'nombre')->ignore($unidad)],
            'abreviatura' => ['required', 'string', 'max:10', Rule::unique('unidades_medida', 'abreviatura')->ignore($unidad)],
        ];
    }
}
