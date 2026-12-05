<?php

namespace App\Http\Requests\Horario;

use App\Enums\Permiso;
use Illuminate\Foundation\Http\FormRequest;

/** Parámetros de negocio de la empresa (spec §1.8 «Configuración por empresa»). */
class ConfiguracionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permiso::ConfiguracionGestionar->value);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'corte_pedidos_minutos' => ['sometimes', 'integer', 'min:0', 'max:240'],
            'limite_personas_grupo' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'duracion_reserva_minutos' => ['sometimes', 'integer', 'min:15', 'max:480'],
            'cancelacion_reserva_horas' => ['sometimes', 'integer', 'min:0', 'max:72'],
            'minutos_sin_pago' => ['sometimes', 'integer', 'min:5', 'max:240'],
            'entrega_domicilio' => ['sometimes', 'boolean'],
            'pedido_minimo_domicilio' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0', 'max:9999'],
            'envio_gratis_desde' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999'],
        ];
    }
}
