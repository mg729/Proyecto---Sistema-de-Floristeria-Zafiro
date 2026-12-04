<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExcepcionAgendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tienda_id' => ['required', 'exists:tiendas,id'],
            'turno_entrega_id' => ['required', 'exists:turnos_entrega,id'],
            'fecha' => [
                'required',
                'date_format:Y-m-d',
                Rule::unique('excepciones_agenda', 'fecha')
                    ->where('tienda_id', $this->input('tienda_id'))
                    ->where('turno_entrega_id', $this->input('turno_entrega_id'))
                    ->ignore($this->route('excepcion')),
            ],
            'cupo_maximo' => ['required', 'integer', 'min:0', 'max:500'],
            'motivo' => ['required', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'fecha.unique' => 'Ya hay una excepción para esa tienda, turno y fecha.',
        ];
    }
}
