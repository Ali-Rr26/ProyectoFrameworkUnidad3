<?php

namespace App\Services\Pedidos;

use App\Exceptions\ComprobanteEnProcesoException;
use App\Models\Pedido;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Comprobante PDF del pedido (caso práctico U3 T4): se genera en la cola y se guarda en
 * disco privado, una carpeta por empresa. No es factura electrónica (SRI: mejora futura).
 */
class ComprobantePedidoService
{
    private const DISCO = 'local';

    public function generar(Pedido $pedido): void
    {
        $pedido->loadMissing(['empresa', 'cliente', 'items.producto', 'ultimoPago']);
        $pdf = Pdf::loadView('pdf.comprobante-pedido', ['pedido' => $pedido])->setPaper('a5');

        Storage::disk(self::DISCO)->put($this->ruta($pedido), $pdf->output());
    }

    /** Ruta absoluta para descargar; 409 si aún no se generó. */
    public function archivo(Pedido $pedido): string
    {
        $disco = Storage::disk(self::DISCO);

        if (! $disco->exists($this->ruta($pedido))) {
            throw new ComprobanteEnProcesoException('El comprobante se genera cuando el pedido se confirma; intente en unos segundos.');
        }

        return $disco->path($this->ruta($pedido));
    }

    public function nombreDescarga(Pedido $pedido): string
    {
        return "comprobante-{$pedido->codigo}.pdf";
    }

    private function ruta(Pedido $pedido): string
    {
        $pedido->loadMissing('empresa');

        return "empresas/{$pedido->empresa->uuid}/pedidos/{$pedido->uuid}.pdf";
    }
}
