<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InventarioTiendaRequest extends FormRequest
{
    use MensajesValidacion;

    public function authorize(): bool
    {
        return true;   // el permiso ya lo revisa el middleware rol:admin
    }

    public function rules(): array
    {
        // stock_actual no se recibe: lo mueven los lotes (compras, consumos y mermas)
        return [
            'stock_minimo' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'ubicacion' => ['nullable', 'string', 'max:60'],
        ];
    }
}
