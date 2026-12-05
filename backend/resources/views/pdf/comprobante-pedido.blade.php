{{-- Comprobante de pedido (no es factura electrónica). Solo últimos 4 dígitos de la tarjeta. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Comprobante {{ $pedido->codigo }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .muted { color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 4px; border-bottom: 1px solid #ddd; text-align: left; }
        .num { text-align: right; }
        .total td { font-weight: bold; border-top: 2px solid #222; }
    </style>
</head>
<body>
    <h1>{{ $pedido->empresa->nombre }}</h1>
    <div class="muted">RUC {{ $pedido->empresa->ruc }} · {{ $pedido->empresa->direccion }}</div>

    <h2 style="font-size:13px">Comprobante de pedido {{ $pedido->codigo }}</h2>
    <div>Fecha: {{ $pedido->created_at?->timezone($pedido->empresa->zona_horaria ?? config('app.timezone'))->format('d/m/Y H:i') }}</div>
    <div>Cliente: {{ $pedido->cliente->nombre }}</div>
    <div>Estado: {{ $pedido->etiquetaEstado() }}</div>
    <div>Entrega: {{ $pedido->tipo_entrega->value === 'domicilio' ? 'A domicilio — '.($pedido->direccion_entrega['calle'] ?? '') : 'Retiro en el local' }}</div>

    <table>
        <thead>
            <tr><th>Producto</th><th class="num">Cant.</th><th class="num">P. unit.</th><th class="num">Subtotal</th></tr>
        </thead>
        <tbody>
            @foreach ($pedido->items as $item)
                <tr>
                    <td>{{ $item->producto->nombre }}</td>
                    <td class="num">{{ $item->cantidad }}</td>
                    <td class="num">${{ $item->precio_unitario }}</td>
                    <td class="num">${{ $item->subtotal() }}</td>
                </tr>
            @endforeach
            <tr><td colspan="3" class="num">Subtotal</td><td class="num">${{ $pedido->subtotal }}</td></tr>
            <tr><td colspan="3" class="num">Envío</td><td class="num">${{ $pedido->costo_envio }}</td></tr>
            <tr class="total"><td colspan="3" class="num">Total</td><td class="num">${{ $pedido->total }}</td></tr>
        </tbody>
    </table>

    @if ($pedido->ultimoPago)
        <p>Pago: {{ ucfirst($pedido->ultimoPago->metodo->value) }}@if ($pedido->ultimoPago->ultimos4) •••• {{ $pedido->ultimoPago->ultimos4 }}@endif
            — {{ $pedido->ultimoPago->estado->etiqueta() }}</p>
    @endif

    <p class="muted">Documento informativo; no constituye factura electrónica.</p>
</body>
</html>
