<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\EmpresaPublicaResource;
use App\Models\Empresa;
use App\Services\Horario\HorarioService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Visitante: cafeterías activas y su estado de atención. */
class EmpresaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return EmpresaPublicaResource::collection(
            Empresa::query()->activas()
                ->when($request->filled('buscar'), fn ($q) => $q->whereLike('nombre', '%'.$request->string('buscar')->value().'%', caseSensitive: false))
                ->orderBy('nombre')
                ->paginate($this->porPagina($request)),
        );
    }

    public function show(Empresa $empresa, HorarioService $horario): EmpresaPublicaResource
    {
        return (new EmpresaPublicaResource($empresa))->conHorario($horario->estado($empresa));
    }
}
