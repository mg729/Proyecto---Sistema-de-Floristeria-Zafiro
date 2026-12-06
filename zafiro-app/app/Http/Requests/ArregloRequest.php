<?php

namespace App\Http\Requests;

use App\Models\VarianteArreglo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ArregloRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $arreglo = $this->route('arreglo');

        return [
            'nombre' => ['required', 'string', 'max:120', Rule::unique('arreglos', 'nombre')->ignore($arreglo?->id)],
            'descripcion' => ['required', 'string', 'max:5000'],
            'descripcion_botanica' => ['nullable', 'string', 'max:5000'],
            'cuidados' => ['nullable', 'string', 'max:5000'],
            'formato_arreglo_id' => ['required', 'integer', 'exists:formatos_arreglo,id'],
            'destacado' => ['sometimes', 'boolean'],
            'activo' => ['sometimes', 'boolean'],
            'ocasiones' => ['nullable', 'array'],
            'ocasiones.*' => ['integer', 'exists:ocasiones,id'],
            'variantes' => ['required', 'array', 'min:1'],
            'variantes.*.id' => ['nullable', 'integer', 'exists:variantes_arreglo,id'],
            'variantes.*.tamano_id' => ['required', 'integer', 'exists:tamanos,id', 'distinct'],
            'variantes.*.sku' => ['required', 'string', 'max:30'],
            'variantes.*.precio' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'variantes.*.activo' => ['sometimes', 'boolean'],
            'imagenes_nuevas' => ['nullable', 'array'],
            'imagenes_nuevas.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $variantes = $this->input('variantes', []);
            $skus = [];
            foreach ($variantes as $i => $variante) {
                $sku = strtoupper(trim((string) ($variante['sku'] ?? '')));
                if ($sku === '') {
                    continue;
                }
                if (isset($skus[$sku])) {
                    $validator->errors()->add("variantes.$i.sku", 'El SKU está repetido en el formulario.');
                }
                $skus[$sku] = true;

                $query = VarianteArreglo::where('sku', $sku);
                if (! empty($variante['id'])) {
                    $query->where('id', '!=', $variante['id']);
                }
                if ($query->exists()) {
                    $validator->errors()->add("variantes.$i.sku", 'Ya existe una variante con este SKU.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre del arreglo.',
            'nombre.unique' => 'Ya existe un arreglo con este nombre.',
            'descripcion.required' => 'Escribe la descripción del arreglo.',
            'formato_arreglo_id.required' => 'Selecciona un formato.',
            'formato_arreglo_id.exists' => 'El formato seleccionado no existe.',
            'variantes.required' => 'Agrega al menos una variante.',
            'variantes.min' => 'Agrega al menos una variante.',
            'variantes.*.tamano_id.required' => 'Selecciona el tamaño.',
            'variantes.*.tamano_id.distinct' => 'No repitas el mismo tamaño.',
            'variantes.*.sku.required' => 'Escribe el SKU.',
            'variantes.*.precio.required' => 'Escribe el precio.',
            'variantes.*.precio.min' => 'El precio no puede ser negativo.',
        ];
    }
}
