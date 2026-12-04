<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

abstract class Controller
{
    // `$this->authorize()` con Policies (reglas/03 «Controladores»).
    use AuthorizesRequests;

    /** `?per_page=` acotado entre 1 y 100; por defecto 20 (reglas/04 «Colecciones»). */
    protected function porPagina(Request $request): int
    {
        return max(1, min($request->integer('per_page', 20), 100));
    }
}
