<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CorregirVentaRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'min:5', 'max:250'],
            'metodo_pago_id' => ['required', 'integer', 'exists:metodos_pago,id'],
            'tipo_beneficio' => ['nullable', 'in:ninguno,porcentaje,monto_fijo,promocion'],
            'valor_beneficio' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variante_id' => ['required', 'integer', 'exists:variantes,id'],
            'items.*.cantidad' => ['required', 'integer', 'min:1'],
            'items.*.precio_unitario' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
