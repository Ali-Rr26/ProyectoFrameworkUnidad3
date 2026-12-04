<?php

namespace App\Support;

use App\Models\Empresa;

/**
 * Empresa de la petición en curso. La establece solo el middleware ResolveEmpresa
 * (reglas/05); la leen EmpresaScope, las Policies y los Services.
 * Registrada como `scoped`: se reinicia en cada petición y cada trabajo en cola.
 */
class EmpresaActual
{
    private ?Empresa $empresa = null;

    public function establecer(Empresa $empresa): void
    {
        $this->empresa = $empresa;
    }

    public function get(): ?Empresa
    {
        return $this->empresa;
    }

    /** Para código que solo corre detrás de ResolveEmpresa. */
    public function obtener(): Empresa
    {
        return $this->empresa ?? throw new \LogicException('No hay empresa resuelta para esta petición.');
    }

    public function id(): ?int
    {
        return $this->empresa?->id;
    }

    public function definida(): bool
    {
        return $this->empresa !== null;
    }

    public function limpiar(): void
    {
        $this->empresa = null;
    }
}
