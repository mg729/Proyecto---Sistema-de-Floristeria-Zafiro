<?php

namespace App\Http\Requests;

use App\Models\AutorizacionCai;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AutorizacionCaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['cai' => strtoupper(trim((string) $this->input('cai')))]);
    }

    public function rules(): array
    {
        return [
            'punto_emision_id' => ['required', 'exists:puntos_emision,id'],
            'cai' => ['required', 'regex:/^[0-9A-F]{6}(-[0-9A-F]{6}){4}-[0-9A-F]{2}$/', 'unique:autorizaciones_cai,cai'],
            'rango_inicial' => ['required', 'integer', 'min:1', 'max:99999999'],
            'rango_final' => ['required', 'integer', 'gt:rango_inicial', 'max:99999999'],
            'fecha_autorizacion' => ['required', 'date', 'before_or_equal:today'],
            'fecha_limite_emision' => ['required', 'date', 'after:fecha_autorizacion', 'after_or_equal:today'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['punto_emision_id', 'rango_inicial', 'rango_final'])) {
                    return;
                }

                $cruce = AutorizacionCai::where('punto_emision_id', $this->input('punto_emision_id'))
                    ->where('rango_inicial', '<=', $this->input('rango_final'))
                    ->where('rango_final', '>=', $this->input('rango_inicial'))
                    ->first(['rango_inicial', 'rango_final']);

                if ($cruce) {
                    $validator->errors()->add('rango_inicial', "El rango se cruza con otro CAI de este punto (del {$cruce->rango_inicial} al {$cruce->rango_final}).");
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'punto_emision_id.required' => 'Elige el punto de emisión.',
            'punto_emision_id.exists' => 'El punto de emisión no existe.',
            'cai.required' => 'Escribe el CAI.',
            'cai.regex' => 'El CAI debe tener el formato XXXXXX-XXXXXX-XXXXXX-XXXXXX-XXXXXX-XX (números y letras A a F).',
            'cai.unique' => 'Ese CAI ya está registrado.',
            'rango_inicial.required' => 'Escribe el número inicial.',
            'rango_inicial.integer' => 'El número inicial debe ser entero.',
            'rango_inicial.min' => 'El número inicial debe ser 1 o mayor.',
            'rango_inicial.max' => 'El número inicial no puede pasar de 8 dígitos.',
            'rango_final.required' => 'Escribe el número final.',
            'rango_final.integer' => 'El número final debe ser entero.',
            'rango_final.gt' => 'El número final debe ser mayor que el inicial.',
            'rango_final.max' => 'El número final no puede pasar de 8 dígitos.',
            'fecha_autorizacion.required' => 'Escribe la fecha de autorización.',
            'fecha_autorizacion.date' => 'La fecha de autorización no es válida.',
            'fecha_autorizacion.before_or_equal' => 'La fecha de autorización no puede ser futura.',
            'fecha_limite_emision.required' => 'Escribe la fecha límite de emisión.',
            'fecha_limite_emision.date' => 'La fecha límite no es válida.',
            'fecha_limite_emision.after' => 'La fecha límite debe ser posterior a la autorización.',
            'fecha_limite_emision.after_or_equal' => 'La fecha límite ya pasó. Ese CAI no se puede usar.',
        ];
    }
}