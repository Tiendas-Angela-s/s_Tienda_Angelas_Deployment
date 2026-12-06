<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVentaRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'clave_operacion' => ['required', 'string', 'max:80'],
            'metodo_pago_id' => ['required', 'integer', 'exists:metodos_pago,id'],
            'tipo_beneficio' => ['nullable', 'in:ninguno,porcentaje,monto_fijo,promocion'],
            'valor_beneficio' => ['nullable', 'numeric', 'min:0'],
            'promocion_id' => ['nullable', 'integer', 'exists:promociones,id'],
            'cliente' => ['nullable', 'array'],
            'cliente.id' => ['nullable', 'integer', 'exists:clientes,id'],
            'cliente.nombre' => ['required_with:cliente', 'string', 'max:120'],
            'cliente.contacto' => ['nullable', 'string', 'max:60'],
            'cliente.finalidad' => ['nullable', 'string', 'max:160'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variante_id' => ['required', 'integer', 'exists:variantes,id'],
            'items.*.cantidad' => ['required', 'integer', 'min:1'],
            'items.*.precio_unitario' => ['required', 'numeric', 'gt:0'],
            'motivo_precio_inusual' => ['nullable', 'string', 'max:240'],
        ];
    }
}
