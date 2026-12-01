<?php

namespace App\Http\Requests;

use App\Models\CategoriaInsumo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InsumoRequest extends FormRequest
{
    use MensajesValidacion;

    public function authorize(): bool
    {
        return true;   // el permiso ya lo revisa el middleware rol:admin
    }

    public function rules(): array
    {
        $insumo = $this->route('insumo');

        // Los datos de la base solo son obligatorios si la categoría elegida es "bases"
        $esBase = $this->slugCategoria() === 'bases';

        return [
            // Datos del insumo (columnas de la tabla insumos)
            'sku' => ['required', 'string', 'max:30', Rule::unique('insumos', 'sku')->ignore($insumo)],
            'nombre' => ['required', 'string', 'max:120'],
            'categoria_insumo_id' => ['required', 'integer', 'exists:categorias_insumo,id'],
            'unidad_medida_id' => ['required', 'integer', 'exists:unidades_medida,id'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'color_nombre' => ['nullable', 'string', 'max:40'],
            'color_hex' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'precio_componente' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'max_por_diseno' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'visible_en_creador' => ['required', 'boolean'],
            'activo' => ['required', 'boolean'],
            'imagen' => ['nullable', 'file'],   // los 4 candados los aplica AlmacenamientoSeguroService

            // Datos de detalles_base (solo para bases)
            'formato_arreglo_id' => [Rule::requiredIf($esBase), 'nullable', 'integer', 'exists:formatos_arreglo,id'],
            'material' => [Rule::requiredIf($esBase), 'nullable', 'string', 'max:60'],
            'capacidad_min_tallos' => [Rule::requiredIf($esBase), 'nullable', 'integer', 'min:1', 'max:65535'],
            'capacidad_max_tallos' => [Rule::requiredIf($esBase), 'nullable', 'integer', 'gte:capacidad_min_tallos', 'max:65535'],
            'diametro_apertura_cm' => [Rule::requiredIf($esBase), 'nullable', 'numeric', 'min:0', 'max:9999.99'],
            'altura_cm' => [Rule::requiredIf($esBase), 'nullable', 'numeric', 'min:0', 'max:9999.99'],
            'cargo_armado' => [Rule::requiredIf($esBase), 'nullable', 'numeric', 'min:0', 'max:99999999.99'],

            // Datos de detalles_flor (flores y follajes; todos opcionales)
            'nombre_cientifico' => ['nullable', 'string', 'max:120'],
            'origen' => ['nullable', 'string', 'max:60'],
            'vida_florero_dias' => ['nullable', 'integer', 'min:1', 'max:255'],
            'temporada' => ['nullable', 'string', 'max:60'],
            'cuidados' => ['nullable', 'string', 'max:2000'],
        ];
    }

    // Slug de la categoría que eligió el usuario en el formulario
    public function slugCategoria(): ?string
    {
        return CategoriaInsumo::whereKey($this->input('categoria_insumo_id'))->value('slug');
    }
}
