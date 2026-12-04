<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoriaInsumoRequest extends FormRequest
{
    use MensajesValidacion;

    public function authorize(): bool
    {
        return true;   // el permiso ya lo revisa el middleware rol:admin
    }

    public function rules(): array
    {
        $categoria = $this->route('categoria');

        return [
            'nombre' => ['required', 'string', 'max:60', Rule::unique('categorias_insumo', 'nombre')->ignore($categoria)],
            'paso_creador' => ['nullable', 'integer', 'between:1,4'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:255'],
        ];
    }
}
