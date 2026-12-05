import { useState } from 'react';
import { Button } from '../../../components/ui';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { useMutacion } from '../../../hooks/useMutacion';
import { subirComprobante } from '../../../services/pedidos.service';

const TIPOS = 'image/jpeg,image/png,application/pdf';
const MAX_BYTES = 5 * 1024 * 1024;

/** Comprobante de transferencia (JPG, PNG o PDF hasta 5 MB). */
export function SubirComprobante({ pedido }: { pedido: string }) {
  const [archivo, setArchivo] = useState<File | null>(null);
  const [error, setError] = useState<string | null>(null);
  const subir = useMutacion((f: File) => subirComprobante(pedido, f), {
    invalidar: [QUERY_KEYS.miPedido(pedido), QUERY_KEYS.misPedidos],
    exito: 'Comprobante enviado. La cafetería lo revisará.',
  });

  return (
    <div className="flex flex-col gap-3">
      <label className="flex flex-col gap-1 text-sm font-medium">
        Comprobante de transferencia
        <input
          type="file"
          accept={TIPOS}
          aria-describedby="comprobante-error"
          className="min-h-11 rounded-md border border-border-input bg-surface p-2 text-text"
          onChange={(e) => {
            const f = e.target.files?.[0] ?? null;
            setError(f && f.size > MAX_BYTES ? 'El archivo supera 5 MB.' : null);
            setArchivo(f);
          }}
        />
      </label>
      {error && (
        <p id="comprobante-error" role="alert" className="text-sm text-danger">
          {error}
        </p>
      )}
      <Button
        disabled={!archivo || Boolean(error)}
        cargando={subir.isPending}
        onClick={() => archivo && subir.mutate(archivo)}
      >
        Enviar comprobante
      </Button>
    </div>
  );
}
