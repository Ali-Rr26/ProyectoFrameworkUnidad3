import type { FormEventHandler, ReactNode } from 'react';
import { MESSAGES } from '../../constants/messages.constants';
import { Button } from './Button';
import { FormError } from './FormError';
import { Modal } from './Modal';

interface FormModalProps {
  abierto: boolean;
  titulo: string;
  onCerrar: () => void;
  onSubmit: FormEventHandler<HTMLFormElement>;
  errorGeneral: string | null;
  valido: boolean;
  enviando: boolean;
  children: ReactNode;
}

/** Modal con formulario (crear/editar): botón deshabilitado si es inválido o se envía. */
export function FormModal({
  abierto,
  titulo,
  onCerrar,
  onSubmit,
  errorGeneral,
  valido,
  enviando,
  children,
}: FormModalProps) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo={titulo}
      pie={
        <>
          <Button variant="secondary" onClick={onCerrar}>
            {MESSAGES.cancelar}
          </Button>
          <Button type="submit" form="form-modal" disabled={!valido} cargando={enviando}>
            Guardar
          </Button>
        </>
      }
    >
      <form id="form-modal" onSubmit={onSubmit} noValidate className="flex flex-col gap-4">
        <FormError mensaje={errorGeneral} />
        {children}
      </form>
    </Modal>
  );
}
