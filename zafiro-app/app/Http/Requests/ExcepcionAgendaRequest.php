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
        $reglasFecha = ['required', 'date_format:Y-m-d'];
        if ($this->isMethod('post')) {
            $reglasFecha[] = 'after_or_equal:today';
        }

        return [
            'tienda_id' => ['required', 'exists:tiendas,id'],
            'turno_entrega_id' => ['required', 'exists:turnos_entrega,id'],
            'fecha' => [
                ...$reglasFecha,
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
            'fecha.after_or_equal' => 'La fecha no puede ser anterior a hoy.',
            'fecha.unique' => 'Ya hay una excepción para esa tienda, turno y fecha.',
        ];
    }
}
