<?php

namespace App\Http\Requests\Empresas;

use App\Http\Requests\Usuarios\ReglasUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Formato de los datos de una empresa; coincide con las columnas de `empresas`. */
final class ReglasEmpresa
{
    /** @return array<string, list<mixed>> */
    public static function datos(?int $ignorarId = null): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('empresas', 'slug')->ignore($ignorarId)],
            'ruc' => ['required', 'string', 'digits:13', Rule::unique('empresas', 'ruc')->ignore($ignorarId)],
            'email' => ['required', 'string', 'email', 'max:255'],
            'telefono' => ReglasUsuario::telefono(),
            'direccion' => ['nullable', 'string', 'max:255'],
            'zona_horaria' => ['nullable', 'string', 'max:64', 'timezone:all'],
        ];
    }

    /** Si no se envía `slug`, se deriva del nombre. */
    public static function normalizarSlug(FormRequest $request): void
    {
        $slug = $request->input('slug');
        $nombre = $request->input('nombre');

        if (is_string($slug)) {
            $request->merge(['slug' => Str::slug($slug)]);
        } elseif ($request->isMethod('post') && is_string($nombre)) {
            $request->merge(['slug' => Str::slug($nombre)]);
        }
    }
}
