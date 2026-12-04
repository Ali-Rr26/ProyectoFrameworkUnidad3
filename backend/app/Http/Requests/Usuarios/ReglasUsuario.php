<?php

namespace App\Http\Requests\Usuarios;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rules\Unique;

/**
 * Reglas de formato de los datos de un usuario, compartidas por registro, alta de
 * personal y alta de empresa. Coinciden con las columnas de `users` (reglas/09).
 */
final class ReglasUsuario
{
    public const TELEFONO_REGEX = '/^\+?[0-9 ]{7,20}$/';

    /** @return list<string> */
    public static function nombre(): array
    {
        return ['required', 'string', 'min:2', 'max:120'];
    }

    /** @return list<string|Unique> */
    public static function email(?int $ignorarId = null): array
    {
        return ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignorarId)];
    }

    /** @return list<string> */
    public static function telefono(): array
    {
        return ['nullable', 'string', 'max:20', 'regex:'.self::TELEFONO_REGEX];
    }

    /** @return list<string|Password> */
    public static function password(): array
    {
        return ['required', 'string', 'confirmed', Password::defaults()];
    }

    /** El correo se compara en minúsculas, igual que lo guarda el modelo. */
    public static function normalizarEmail(FormRequest $request, string $campo = 'email'): void
    {
        $email = $request->input($campo);

        if (is_string($email)) {
            $request->merge([$campo => mb_strtolower(trim($email))]);
        }
    }
}
