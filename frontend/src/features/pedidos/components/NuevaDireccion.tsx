import { Button, FormModal, Input } from '../../../components/ui';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { useFormularioModal } from '../../../hooks/useFormularioModal';
import { useMutacion } from '../../../hooks/useMutacion';
import { crearDireccion } from '../../../services/catalogo.service';
import type { Direccion } from '../../catalogo/types';
import { direccionSchema } from '../schemas/pedido.schema';
import type { DireccionForm } from '../schemas/pedido.schema';

const VACIO: DireccionForm = { alias: '', calle: '', referencia: '', telefono: '' };

/** Alta rápida de dirección desde el checkout. */
export function NuevaDireccion({ onCreada }: { onCreada: (direccion: Direccion) => void }) {
  const modal = useFormularioModal<DireccionForm, true>(direccionSchema, VACIO);
  const {
    register,
    handleSubmit,
    formState: { errors, isValid },
  } = modal.form;
  const crear = useMutacion(crearDireccion, {
    invalidar: [QUERY_KEYS.direcciones],
    alTerminar: (d) => {
      onCreada(d);
      modal.cerrar();
    },
  });

  return (
    <>
      <Button variant="secondary" size="sm" onClick={() => modal.abrir(true)}>
        Nueva dirección
      </Button>
      <FormModal
        abierto={modal.abierto}
        titulo="Nueva dirección"
        onCerrar={modal.cerrar}
        onSubmit={handleSubmit((d) =>
          crear.mutate({ ...d, referencia: d.referencia || null }, { onError: modal.fallo }),
        )}
        errorGeneral={modal.errorGeneral}
        valido={isValid}
        enviando={crear.isPending}
      >
        <Input label="Alias" error={errors.alias?.message} {...register('alias')} />
        <Input label="Dirección" error={errors.calle?.message} {...register('calle')} />
        <Input
          label="Referencia (opcional)"
          error={errors.referencia?.message}
          {...register('referencia')}
        />
        <Input
          label="Teléfono"
          type="tel"
          error={errors.telefono?.message}
          {...register('telefono')}
        />
      </FormModal>
    </>
  );
}
