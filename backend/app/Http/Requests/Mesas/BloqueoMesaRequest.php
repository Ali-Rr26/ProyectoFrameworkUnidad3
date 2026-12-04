<?php

namespace App\Http\Requests\Mesas;

use App\Support\Franja;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class BloqueoMesaRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('gestionarDisponibilidad', $this->route('mesa'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'inicio' => ['required', 'date'],
            'fin' => ['required', 'date', 'after:inicio'],
            'motivo' => ['required', 'string', 'min:3', 'max:200'],
        ];
    }

    public function franja(): Franja
    {
        return new Franja(CarbonImmutable::parse($this->string('inicio')->value()), CarbonImmutable::parse($this->string('fin')->value()));
    }
}
