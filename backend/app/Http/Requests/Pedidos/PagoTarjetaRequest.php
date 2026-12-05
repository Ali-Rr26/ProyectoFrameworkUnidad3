<?php

namespace App\Http\Requests\Pedidos;

use App\Services\Pagos\Pasarela\DatosTarjeta;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Datos de tarjeta: se validan y pasan a la pasarela; nunca se guardan (spec §1.5). */
class PagoTarjetaRequest extends FormRequest
{
    use ConIdempotencyKey;

    /** @var list<string> */
    protected $dontFlash = ['numero', 'cvv', 'vencimiento'];

    public function authorize(): Response
    {
        return Gate::inspect('pagar', $this->route('pedido'));
    }

    protected function prepareForValidation(): void
    {
        $this->incorporarIdempotencyKey();
        $this->merge(['numero' => preg_replace('/\D/', '', (string) $this->input('numero'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->reglaIdempotencyKey(),
            'numero' => ['required', 'digits_between:13,19'],
            'cvv' => ['required', 'digits_between:3,4'],
            // MM/AA, no vencida.
            'vencimiento' => ['required', 'date_format:m/y', 'after_or_equal:'.now()->startOfMonth()->format('m/y')],
            'titular' => ['required', 'string', 'min:3', 'max:120'],
        ];
    }

    public function tarjeta(): DatosTarjeta
    {
        return new DatosTarjeta(
            $this->string('numero')->value(),
            $this->string('cvv')->value(),
            $this->string('vencimiento')->value(),
            $this->string('titular')->value(),
        );
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['numero' => 'número de tarjeta', 'cvv' => 'CVV', 'vencimiento' => 'vencimiento', 'titular' => 'titular'];
    }
}
