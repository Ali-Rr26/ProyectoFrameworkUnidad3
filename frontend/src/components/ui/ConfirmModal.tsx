import { useState } from 'react';
import type { ReactNode } from 'react';
import { MESSAGES } from '../../constants/messages.constants';
import { Button } from './Button';
import { Modal } from './Modal';
import { Textarea } from './Textarea';

interface ConfirmModalProps {
  abierto: boolean;
  titulo: string;
  children?: ReactNode;
  /** Pide motivo (mín. 3 caracteres) cuando la acción lo exige (spec §1.3). */
  pideMotivo?: boolean;
  textoConfirmar?: string;
  peligro?: boolean;
  cargando?: boolean;
  /** Deshabilita «Confirmar» mientras el contenido no esté completo. */
  bloqueado?: boolean;
  onConfirmar: (motivo?: string) => void;
  onCerrar: () => void;
}

/** Confirmación de acciones destructivas o irreversibles, con motivo opcional. */
export function ConfirmModal({
  abierto,
  titulo,
  children,
  pideMotivo = false,
  textoConfirmar = MESSAGES.confirmar,
  peligro = false,
  cargando = false,
  bloqueado = false,
  onConfirmar,
  onCerrar,
}: ConfirmModalProps) {
  const [motivo, setMotivo] = useState('');
  const motivoValido = !pideMotivo || motivo.trim().length >= 3;

  const cerrar = () => {
    setMotivo('');
    onCerrar();
  };

  return (
    <Modal
      abierto={abierto}
      onCerrar={cerrar}
      titulo={titulo}
      pie={
        <>
          <Button variant="secondary" onClick={cerrar}>
            {MESSAGES.cancelar}
          </Button>
          <Button
            variant={peligro ? 'danger' : 'primary'}
            disabled={!motivoValido || bloqueado}
            cargando={cargando}
            onClick={() => onConfirmar(pideMotivo ? motivo.trim() : undefined)}
          >
            {textoConfirmar}
          </Button>
        </>
      }
    >
      <div className="flex flex-col gap-4">
        {children}
        {pideMotivo && (
          <Textarea
            label={MESSAGES.motivo}
            value={motivo}
            onChange={(e) => setMotivo(e.target.value)}
            maxLength={500}
            required
          />
        )}
      </div>
    </Modal>
  );
}
