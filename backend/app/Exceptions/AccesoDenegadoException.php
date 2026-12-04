<?php

namespace App\Exceptions;

use App\Enums\CodigoError;

/** Acceso rechazado por el estado de la cuenta o de su empresa (403 con código propio). */
class AccesoDenegadoException extends DominioException
{
    public function __construct(string $message, private readonly CodigoError $codigo)
    {
        parent::__construct($message);
    }

    public static function usuarioInactivo(): self
    {
        return new self('Su cuenta está desactivada. Comuníquese con el administrador.', CodigoError::UsuarioInactivo);
    }

    public static function empresaSuspendida(): self
    {
        return new self('La empresa está suspendida. Comuníquese con la plataforma.', CodigoError::EmpresaSuspendida);
    }

    public static function sinEmpresa(): self
    {
        return new self('Su cuenta no pertenece a ninguna empresa.', CodigoError::SinEmpresa);
    }

    public function status(): int
    {
        return 403;
    }

    public function codigo(): CodigoError
    {
        return $this->codigo;
    }
}
