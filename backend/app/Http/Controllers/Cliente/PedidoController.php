<?php

namespace App\Http\Controllers\Cliente;

use App\Enums\MetodoPago;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pedidos\CotizarEnvioRequest;
use App\Http\Requests\Pedidos\StorePedidoRequest;
use App\Http\Resources\PedidoResource;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\User;
use App\Services\Pedidos\ComprobantePedidoService;
use App\Services\Pedidos\PedidoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Pedidos del cliente: los suyos en todas las cafeterías (spec §4.9.5). */
class PedidoController extends Controller
{
    private const RELACIONES = ['empresa', 'items.producto', 'ultimoPago', 'repartidor'];

    public function __construct(private readonly PedidoService $pedidos) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return PedidoResource::collection(
            $user->pedidos()->with(self::RELACIONES)->latest()->latest('id')->paginate($this->porPagina($request)),
        );
    }

    public function store(StorePedidoRequest $request, Empresa $empresa): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $pedido = $this->pedidos->crear(
            $empresa, $user, $request->items(), $request->enum('metodo_pago', MetodoPago::class),
            $request->validated('notas'), $request->idempotencyKey(), $request->entrega(),
        );

        // Repetición con la misma clave: 200 con el pedido ya creado.
        return (new PedidoResource($pedido->load(self::RELACIONES)))
            ->response()->setStatusCode($pedido->wasRecentlyCreated ? 201 : 200);
    }

    /** Subtotal, recargo por envío y total antes de pedir (no reserva stock). */
    public function cotizar(CotizarEnvioRequest $request, Empresa $empresa): JsonResponse
    {
        return response()->json(['data' => $this->pedidos->cotizar($empresa, $request->items(), $request->entrega())]);
    }

    public function show(Pedido $pedido): PedidoResource
    {
        $this->authorize('verPropio', $pedido);

        return new PedidoResource($pedido->load([...self::RELACIONES, 'historial']));
    }

    public function cancelar(Request $request, Pedido $pedido): PedidoResource
    {
        $this->authorize('cancelarPropio', $pedido);
        /** @var User $user */
        $user = $request->user();

        return new PedidoResource($this->pedidos->cancelarPorCliente($pedido, $user)->load(self::RELACIONES));
    }

    /** PDF del pedido (generado en cola); 409 COMPROBANTE_EN_PROCESO si aún no existe. */
    public function comprobante(Pedido $pedido, ComprobantePedidoService $comprobantes): BinaryFileResponse
    {
        $this->authorize('verPropio', $pedido);

        return response()->download($comprobantes->archivo($pedido), $comprobantes->nombreDescarga($pedido), ['Content-Type' => 'application/pdf']);
    }
}
