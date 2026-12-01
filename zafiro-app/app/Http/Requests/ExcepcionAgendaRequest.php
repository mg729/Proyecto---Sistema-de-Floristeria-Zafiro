<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExcepcionAgendaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
            'tienda_id' => ['required', 'exists:tiendas,id'],
            'turno_entrega_id' => ['required', 'exists:turnos_entrega,id'],
            'fecha' => [
                'required',
                'date',
                Rule::unique('excepciones_agenda', 'fecha')
                    ->where(fn ($q) => $q
                        ->where('tienda_id', $this->tienda_id)
                        ->where('turno_entrega_id', $this->turno_entrega_id)
                    )
                    ->ignore($this->route('excepcion')),
            ],
            'motivo' => ['required', 'string', 'max:150'],
            'activo' => ['required', 'boolean'],
        ];
    }
}
