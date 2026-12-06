import { useState } from 'react';
import { Button, FileInput } from '../../../components/ui';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { useMutacion } from '../../../hooks/useMutacion';
import { subirComprobante } from '../../../services/pedidos.service';

/** Comprobante de transferencia (JPG, PNG o PDF hasta 5 MB). */
export function SubirComprobante({ pedido }: { pedido: string }) {
  const [archivo, setArchivo] = useState<File | null>(null);
  const subir = useMutacion((f: File) => subirComprobante(pedido, f), {
    invalidar: [QUERY_KEYS.miPedido(pedido), QUERY_KEYS.misPedidos],
    exito: 'Comprobante enviado. La cafetería lo revisará.',
  });

  return (
    <div className="flex flex-col gap-3">
      <FileInput
        label="Comprobante de transferencia"
        accept="image/jpeg,image/png,application/pdf"
        maxBytes={5 * 1024 * 1024}
        onCambiar={setArchivo}
      />
      <Button
        disabled={!archivo}
        cargando={subir.isPending}
        onClick={() => archivo && subir.mutate(archivo)}
      >
        Enviar comprobante
      </Button>
    </div>
  );
}
