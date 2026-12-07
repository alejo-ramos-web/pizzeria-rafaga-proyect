<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegistrarPedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // el acceso por rol lo controla RolMiddleware
    }

    public function rules(): array
    {
        return [
            'id_cliente' => 'required|exists:clientes,id_cliente',
            'nombre_referencia' => 'nullable|string|max:60',
            'items' => 'required|array',
            'items.*' => 'array',
            'items.*.*' => 'integer|min:0|max:50',
            'descuento_pct' => 'nullable|numeric|min:0|max:100',
            'pagos.qr' => 'nullable|numeric|min:0',
            'pagos.efectivo_recibido' => 'nullable|numeric|min:0',
        ];
    }

    public function attributes(): array
    {
        return ['id_cliente' => 'cliente', 'nombre_referencia' => 'nombre para llamar', 'items' => 'pizzas', 'descuento_pct' => 'descuento',
            'items.*.*' => 'cantidad', 'pagos.qr' => 'monto QR', 'pagos.efectivo_recibido' => 'efectivo recibido'];
    }
}
