import { useState } from 'react';
import { PageHeader } from '../../components/layout/PageHeader';
import {
  Badge,
  Button,
  Checkbox,
  ConfirmModal,
  FormModal,
  Input,
  QueryState,
  Table,
} from '../../components/ui';
import { QUERY_KEYS } from '../../constants/query-keys.constants';
import { useMesas } from '../../features/catalogo/hooks/useCatalogo';
import { mesaSchema } from '../../features/catalogo/schemas/catalogo.schema';
import type { MesaForm } from '../../features/catalogo/schemas/catalogo.schema';
import type { Mesa } from '../../features/catalogo/types';
import { useFormularioModal } from '../../hooks/useFormularioModal';
import { useMutacion } from '../../hooks/useMutacion';
import { eliminarMesa, guardarMesa } from '../../services/catalogo.service';

const VACIA: MesaForm = { numero: 1, capacidad: 2, zona: '', activa: true };

export default function MesasPage() {
  const consulta = useMesas();
  const modal = useFormularioModal<MesaForm, Mesa>(mesaSchema, VACIA);
  const [borrando, setBorrando] = useState<Mesa | null>(null);
  const { register, handleSubmit, formState } = modal.form;
  const guardar = useMutacion(
    (d: MesaForm) => guardarMesa({ ...d, zona: d.zona || null }, modal.editando?.uuid),
    {
      invalidar: [QUERY_KEYS.mesas],
      exito: 'Mesa guardada.',
      alTerminar: modal.cerrar,
    },
  );
  // 409 si la mesa tiene reservas: el mensaje del backend sugiere desactivarla.
  const eliminar = useMutacion((m: Mesa) => eliminarMesa(m.uuid), {
    invalidar: [QUERY_KEYS.mesas],
    exito: 'Mesa eliminada.',
    alTerminar: () => setBorrando(null),
  });

  return (
    <>
      <PageHeader
        titulo="Mesas"
        acciones={<Button onClick={() => modal.abrir(null)}>Nueva mesa</Button>}
      />
      <QueryState
        consulta={consulta}
        vacio={(p) => p.data.length === 0}
        textoVacio="Aún no hay mesas."
      >
        {(p) => (
          <Table
            titulo="Mesas"
            filas={p.data}
            claveFila={(m) => m.uuid}
            columnas={[
              { clave: 'numero', encabezado: 'Número', celda: (m) => m.numero, numerica: true },
              {
                clave: 'capacidad',
                encabezado: 'Capacidad',
                celda: (m) => m.capacidad,
                numerica: true,
              },
              { clave: 'zona', encabezado: 'Zona', celda: (m) => m.zona ?? '—' },
              {
                clave: 'activa',
                encabezado: 'Estado',
                celda: (m) => (
                  <Badge tono={m.activa ? 'success' : 'neutral'}>
                    {m.activa ? 'Activa' : 'Inactiva'}
                  </Badge>
                ),
              },
              {
                clave: 'acciones',
                encabezado: 'Acciones',
                celda: (m) => (
                  <div className="flex flex-wrap gap-2">
                    <Button
                      size="sm"
                      variant="secondary"
                      onClick={() =>
                        modal.abrir(m, {
                          numero: m.numero,
                          capacidad: m.capacidad,
                          zona: m.zona ?? '',
                          activa: m.activa,
                        })
                      }
                    >
                      Editar
                    </Button>
                    <Button size="sm" variant="danger" onClick={() => setBorrando(m)}>
                      Eliminar
                    </Button>
                  </div>
                ),
              },
            ]}
          />
        )}
      </QueryState>
      <FormModal
        abierto={modal.abierto}
        titulo={modal.editando ? `Editar mesa ${modal.editando.numero}` : 'Nueva mesa'}
        onCerrar={modal.cerrar}
        onSubmit={handleSubmit((d) => guardar.mutate(d, { onError: modal.fallo }))}
        errorGeneral={modal.errorGeneral}
        valido={formState.isValid}
        enviando={guardar.isPending}
      >
        <div className="grid gap-4 md:grid-cols-2">
          <Input
            label="Número"
            type="number"
            min={1}
            error={formState.errors.numero?.message}
            {...register('numero', { valueAsNumber: true })}
          />
          <Input
            label="Capacidad"
            type="number"
            min={1}
            error={formState.errors.capacidad?.message}
            {...register('capacidad', { valueAsNumber: true })}
          />
        </div>
        <Input
          label="Zona (opcional)"
          error={formState.errors.zona?.message}
          {...register('zona')}
        />
        <Checkbox label="Activa" {...register('activa')} />
      </FormModal>
      <ConfirmModal
        abierto={borrando !== null}
        titulo="Eliminar mesa"
        peligro
        textoConfirmar="Eliminar"
        cargando={eliminar.isPending}
        onConfirmar={() => borrando && eliminar.mutate(borrando)}
        onCerrar={() => setBorrando(null)}
      >
        <p>¿Eliminar la mesa {borrando?.numero}?</p>
      </ConfirmModal>
    </>
  );
}
