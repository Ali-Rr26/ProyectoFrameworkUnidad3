import { useState } from 'react';
import { Button, FileInput, Modal } from '../../../components/ui';
import { MESSAGES } from '../../../constants/messages.constants';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { useMutacion } from '../../../hooks/useMutacion';
import { eliminarImagenProducto, subirImagenProducto } from '../../../services/catalogo.service';
import type { Producto } from '../types';

/** Imagen del producto (JPG, PNG o WebP hasta 2 MB). */
export function ImagenProducto({
  producto,
  onCerrar,
}: {
  producto: Producto | null;
  onCerrar: () => void;
}) {
  const [archivo, setArchivo] = useState<File | null>(null);
  const opciones = { invalidar: [QUERY_KEYS.catalogo], alTerminar: onCerrar };
  const subir = useMutacion((f: File) => subirImagenProducto(producto?.uuid ?? '', f), {
    ...opciones,
    exito: 'Imagen actualizada.',
  });
  const quitar = useMutacion(() => eliminarImagenProducto(producto?.uuid ?? ''), {
    ...opciones,
    exito: 'Imagen eliminada.',
  });

  return (
    <Modal
      abierto={producto !== null}
      onCerrar={onCerrar}
      titulo={`Imagen de ${producto?.nombre ?? ''}`}
      pie={
        <>
          <Button variant="secondary" onClick={onCerrar}>
            {MESSAGES.cancelar}
          </Button>
          {producto?.imagen_url && (
            <Button
              variant="danger"
              cargando={quitar.isPending}
              onClick={() => quitar.mutate(undefined)}
            >
              Quitar imagen
            </Button>
          )}
          <Button
            disabled={!archivo}
            cargando={subir.isPending}
            onClick={() => archivo && subir.mutate(archivo)}
          >
            Subir
          </Button>
        </>
      }
    >
      <div className="flex flex-col gap-4">
        {producto?.imagen_url && (
          <img
            src={producto.imagen_url}
            alt=""
            className="aspect-video w-full max-w-full rounded-md object-cover"
          />
        )}
        <FileInput
          label="Nueva imagen"
          accept="image/jpeg,image/png,image/webp"
          maxBytes={2 * 1024 * 1024}
          onCambiar={setArchivo}
        />
      </div>
    </Modal>
  );
}
