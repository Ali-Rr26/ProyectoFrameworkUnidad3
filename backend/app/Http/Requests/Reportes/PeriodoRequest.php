<?php

namespace App\Http\Requests\Reportes;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Rango de fechas (máx. 1 año, por defecto los últimos 30 días) y formato de salida para
 * reportes y auditoría. La autorización la hace el controlador (varía por reporte).
 */
class PeriodoRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'desde' => ['sometimes', 'date_format:Y-m-d'],
            'hasta' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'formato' => ['sometimes', 'in:json,csv'],
        ];
    }

    /**
     * Inicio del primer día y fin del último, en la zona horaria dada.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function periodo(string $zona): array
    {
        $hasta = $this->filled('hasta') ? CarbonImmutable::parse($this->string('hasta')->value(), $zona) : CarbonImmutable::now($zona);
        $desde = $this->filled('desde') ? CarbonImmutable::parse($this->string('desde')->value(), $zona) : $hasta->subDays(29);

        if ($desde->diffInDays($hasta) > 366) {
            $desde = $hasta->subDays(366);
        }

        return [$desde->startOfDay(), $hasta->endOfDay()];
    }

    public function csv(): bool
    {
        return $this->input('formato') === 'csv';
    }
}
