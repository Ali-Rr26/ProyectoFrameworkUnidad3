<?php

namespace App\Http\Requests\Reservas;

use App\Models\Mesa;
use App\Support\EmpresaActual;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Mesas activas de la propia empresa para un grupo grande. */
class AprobarReservaRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('aprobar', $this->route('reserva'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'mesas' => ['required', 'array', 'min:1', 'max:10'],
            'mesas.*' => ['required', 'uuid', 'distinct', Rule::exists('mesas', 'uuid')
                ->where('empresa_id', app(EmpresaActual::class)->id())->where('activa', true)],
        ];
    }

    /** @return Collection<int, Mesa> */
    public function mesas(): Collection
    {
        /** @var list<string> $uuids */
        $uuids = $this->validated('mesas');

        return Mesa::query()->whereIn('uuid', $uuids)->orderBy('numero')->get();
    }
}
