<?php

namespace App\Http\Requests\Reservas;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Rechazar (Supervisor) o cancelar (personal): el motivo es obligatorio (spec §1.3). */
class MotivoReservaRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect($this->routeIs('*.rechazar') ? 'aprobar' : 'gestionar', $this->route('reserva'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'min:3', 'max:500']];
    }

    public function motivo(): string
    {
        return (string) $this->validated('motivo');
    }
}
