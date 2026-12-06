import { useState } from 'react';
import { Button, ConfirmModal, FormModal, Input, QueryState, Table } from '../../../components/ui';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { useFormularioModal } from '../../../hooks/useFormularioModal';
import { useMutacion } from '../../../hooks/useMutacion';
import { crearCierre, eliminarCierre } from '../../../services/administracion.service';
import { hoyISO } from '../../../utils/fechas';
import { useCierres } from '../hooks/useHorario';
import { cierreSchema } from '../schemas/configuracion.schema';
import type { CierreForm } from '../schemas/configuracion.schema';
import type { CierreEspecial } from '../types';

const VACIO: CierreForm = { fecha: '', motivo: '' };

/** Días cerrados (feriados, mantenimiento): no se aceptan pedidos ni reservas. */
export function CierresEspeciales() {
  const consulta = useCierres();
  const modal = useFormularioModal<CierreForm, true>(cierreSchema, VACIO);
  const [borrando, setBorrando] = useState<CierreEspecial | null>(null);
  const { register, handleSubmit, formState } = modal.form;
  const crear = useMutacion(crearCierre, {
    invalidar: [QUERY_KEYS.horario],
    exito: 'Cierre registrado.',
    alTerminar: modal.cerrar,
  });
  const eliminar = useMutacion((c: CierreEspecial) => eliminarCierre(c.uuid), {
    invalidar: [QUERY_KEYS.horario],
    exito: 'Cierre eliminado.',
    alTerminar: () => setBorrando(null),
  });

  return (
    <section aria-labelledby="t-cierres" className="flex max-w-2xl flex-col gap-3">
      <div className="flex items-center justify-between gap-2">
        <h2 id="t-cierres" className="text-lg font-semibold">
          Cierres especiales
        </h2>
        <Button size="sm" onClick={() => modal.abrir(true)}>
          Nuevo cierre
        </Button>
      </div>
      <QueryState
        consulta={consulta}
        vacio={(p) => p.data.length === 0}
        textoVacio="No hay cierres programados."
      >
        {(p) => (
          <Table
            titulo="Cierres especiales"
            filas={p.data}
            claveFila={(c) => c.uuid}
            columnas={[
              { clave: 'fecha', encabezado: 'Fecha', celda: (c) => c.fecha },
              { clave: 'motivo', encabezado: 'Motivo', celda: (c) => c.motivo },
              {
                clave: 'acciones',
                encabezado: 'Acciones',
                celda: (c) => (
                  <Button size="sm" variant="danger" onClick={() => setBorrando(c)}>
                    Eliminar
                  </Button>
                ),
              },
            ]}
          />
        )}
      </QueryState>
      <FormModal
        abierto={modal.abierto}
        titulo="Nuevo cierre"
        onCerrar={modal.cerrar}
        onSubmit={handleSubmit((d) => crear.mutate(d, { onError: modal.fallo }))}
        errorGeneral={modal.errorGeneral}
        valido={formState.isValid}
        enviando={crear.isPending}
      >
        <Input
          label="Fecha"
          type="date"
          min={hoyISO()}
          error={formState.errors.fecha?.message}
          {...register('fecha')}
        />
        <Input label="Motivo" error={formState.errors.motivo?.message} {...register('motivo')} />
      </FormModal>
      <ConfirmModal
        abierto={borrando !== null}
        titulo="Eliminar cierre"
        peligro
        textoConfirmar="Eliminar"
        cargando={eliminar.isPending}
        onConfirmar={() => borrando && eliminar.mutate(borrando)}
        onCerrar={() => setBorrando(null)}
      >
        <p>
          {borrando?.fecha}: {borrando?.motivo}
        </p>
      </ConfirmModal>
    </section>
  );
}
