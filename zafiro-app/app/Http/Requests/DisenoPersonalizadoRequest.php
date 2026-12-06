<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// I3 - Diseño del Creador 3D. Llega como multipart: "datos" (JSON del diseño) + "imagen" (foto del modelo 3D)
class DisenoPersonalizadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $datos = json_decode((string) $this->input('datos'), true);

        if (is_array($datos)) {
            unset($datos['imagen']);
            $this->merge($datos);
        }
    }

    public function rules(): array
    {
        return [
            'nombre' => ['nullable', 'string', 'max:100'],
            'tienda_id' => ['required', 'integer', Rule::exists('tiendas', 'id')->where('activo', true)->whereNull('deleted_at')],
            'base_id' => ['required', 'integer'],
            'tallos' => ['required', 'array', 'min:1'],
            'tallos.*' => ['integer'],
            'complementos' => ['nullable', 'array'],
            'complementos.*' => ['integer', 'min:1'],

            'liston' => ['required', 'array'],
            'liston.estilo' => ['required', Rule::in(['saten', 'organza', 'terciopelo', 'grosgrain', 'metalizado', 'yute', 'ninguno'])],
            'liston.color' => ['required', 'string', 'regex:/^(auto|#[0-9A-Fa-f]{6})$/'],
            'liston.chongo' => ['required', Rule::in(['clasico', 'doble', 'pompon', 'ninguno'])],
            'liston.hex' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'liston.descripcion' => ['nullable', 'string', 'max:150'],

            'tarjeta' => ['required', 'array'],
            'tarjeta.activa' => ['required', 'boolean'],
            'tarjeta.plantilla_id' => ['nullable', 'integer', Rule::exists('plantillas_tarjeta', 'id')->where('activo', true)],
            'tarjeta.para' => ['nullable', 'string', 'max:100'],
            'tarjeta.mensaje' => ['nullable', 'string', 'max:500'],
            'tarjeta.firma' => ['nullable', 'string', 'max:100'],

            'camara' => ['nullable', 'array'],
            'camara.posicion' => ['nullable', 'array', 'size:3'],
            'camara.posicion.*' => ['numeric'],
            'camara.objetivo' => ['nullable', 'array', 'size:3'],
            'camara.objetivo.*' => ['numeric'],

            'imagen' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'tienda_id.required' => 'Elige la sucursal que preparará tu arreglo.',
            'tienda_id.exists' => 'Esa sucursal no está disponible.',
            'base_id.required' => 'Elige una base para tu arreglo.',
            'tallos.required' => 'Agrega al menos una flor o follaje.',
            'tallos.min' => 'Agrega al menos una flor o follaje.',
            'tarjeta.plantilla_id.exists' => 'Ese diseño de tarjeta ya no está disponible.',
            'tarjeta.para.max' => 'El campo "Para" admite hasta 100 caracteres.',
            'tarjeta.mensaje.max' => 'El mensaje de la tarjeta admite hasta 500 caracteres.',
            'tarjeta.firma.max' => 'La firma admite hasta 100 caracteres.',
            'nombre.max' => 'El nombre del diseño admite hasta 100 caracteres.',
            'imagen.required' => 'No se pudo tomar la foto del diseño. Intenta de nuevo.',
            'imagen.mimes' => 'La foto del diseño no tiene un formato válido.',
            'imagen.max' => 'La foto del diseño es demasiado grande.',
            '*.in' => 'Opción no válida.',
            '*.regex' => 'Color no válido.',
            '*.integer' => 'Valor no válido.',
            '*.numeric' => 'Valor no válido.',
            '*.array' => 'Datos del diseño no válidos.',
        ];
    }
}
