<?php

namespace App\Http\Controllers\App;

use App\Enums\EstadoPedido;
use App\Enums\Permiso;
use App\Enums\TipoEntrega;
use App\Http\Controllers\Controller;
use App\Http\Resources\PedidoResource;
use App\Models\Pedido;
use App\Models\User;
use App\Services\Pedidos\ComprobantePedidoService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Pedidos de la empresa para el personal (spec §4.9.3). */
class PedidoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Pedido::class);

        $filtros = $request->validate([
            'estado' => ['sometimes', Rule::enum(EstadoPedido::class)],
            'desde' => ['sometimes', 'date'],
            'hasta' => ['sometimes', 'date', 'after_or_equal:desde'],
            'codigo' => ['sometimes', 'string', 'max:20'],
            'tipo_entrega' => ['sometimes', Rule::enum(TipoEntrega::class)],
        ]);
        /** @var User $actor */
        $actor = $request->user();

        $pedidos = Pedido::query()
            ->with(['cliente', 'items.producto', 'ultimoPago', 'repartidor'])
            // Repartidor: solo los pedidos que le asignaron.
            ->when(! $actor->tienePermiso(Permiso::PedidosVerTodos), fn ($q) => $q->where('repartidor_id', $actor->id))
            ->when($filtros['tipo_entrega'] ?? null, fn ($q, string $tipo) => $q->where('tipo_entrega', $tipo))
            ->when($filtros['estado'] ?? null, fn ($q, string $estado) => $q->where('estado', $estado))
            ->when($filtros['desde'] ?? null, fn ($q, string $desde) => $q->whereDate('created_at', '>=', $desde))
            ->when($filtros['hasta'] ?? null, fn ($q, string $hasta) => $q->whereDate('created_at', '<=', $hasta))
            ->when($filtros['codigo'] ?? null, fn ($q, string $codigo) => $q->where('codigo', mb_strtoupper($codigo)))
            ->latest()->latest('id')
            ->paginate($this->porPagina($request));

        return PedidoResource::collection($pedidos);
    }

    public function show(Pedido $pedido): PedidoResource
    {
        $this->authorize('view', $pedido);

        return new PedidoResource($pedido->load(['cliente', 'items.producto', 'ultimoPago', 'historial', 'repartidor']));
    }

    /** PDF del pedido (generado en cola); 409 COMPROBANTE_EN_PROCESO si aún no existe. */
    public function comprobante(Pedido $pedido, ComprobantePedidoService $comprobantes): BinaryFileResponse
    {
        $this->authorize('view', $pedido);

        return response()->download($comprobantes->archivo($pedido), $comprobantes->nombreDescarga($pedido), ['Content-Type' => 'application/pdf']);
    }
}
