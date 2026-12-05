<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportación CSV en streaming (no carga todo en memoria). BOM UTF-8 para que Excel
 * muestre bien las tildes; celdas que empiezan con = + - @ se neutralizan (inyección
 * de fórmulas, OWASP «CSV Injection»).
 */
final class Csv
{
    /**
     * @param  list<string>  $encabezados
     * @param  iterable<array<int|string, mixed>>  $filas
     */
    public static function descargar(string $nombre, array $encabezados, iterable $filas): StreamedResponse
    {
        return response()->streamDownload(function () use ($encabezados, $filas): void {
            $salida = fopen('php://output', 'w');

            if ($salida === false) {
                return;
            }

            fwrite($salida, "\u{FEFF}");
            fputcsv($salida, $encabezados, escape: '');

            foreach ($filas as $fila) {
                fputcsv($salida, array_map(self::celda(...), array_values($fila)), escape: '');
            }

            fclose($salida);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function celda(mixed $valor): string
    {
        $texto = is_scalar($valor) ? (string) $valor : (string) json_encode($valor, JSON_UNESCAPED_UNICODE);

        return $texto !== '' && in_array($texto[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($texto)
            ? "'".$texto
            : $texto;
    }
}
