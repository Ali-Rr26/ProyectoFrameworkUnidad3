<?php

namespace App\Http\Requests\Reservas;

use App\Http\Requests\Pedidos\ConIdempotencyKey;
use App\Models\Reserva;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/** Reserva del cliente: inicio y personas. El fin, la mesa y el estado los decide el servidor. */
class StoreReservaRequest extends FormRequest
{
    use ConIdempotencyKey;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Reserva::class);
    }

    protected function prepareForValidation(): void
    {
        $this->incorporarIdempotencyKey();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->reglaIdempotencyKey(),
            'inicio' => ['required', 'date', 'after:now', 'before:+60 days'],
            'personas' => ['required', 'integer', 'min:1', 'max:50'],
            'notas' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function inicio(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('inicio')->value());
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['inicio' => 'fecha y hora', 'personas' => 'personas', 'notas' => 'notas'];
    }
}
