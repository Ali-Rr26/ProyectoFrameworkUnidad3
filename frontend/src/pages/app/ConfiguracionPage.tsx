import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { PageHeader } from '../../components/layout/PageHeader';
import {
  Badge,
  Button,
  Checkbox,
  FormError,
  FormModal,
  Input,
  QueryState,
  Table,
} from '../../components/ui';
import { QUERY_KEYS } from '../../constants/query-keys.constants';
import { numeroONulo } from '../../features/catalogo/schemas/catalogo.schema';
import type { ZonaEnvio } from '../../features/catalogo/types';
import { useConfiguracion, useZonas } from '../../features/horario/hooks/useHorario';
import {
  configuracionSchema,
  zonaSchema,
} from '../../features/horario/schemas/configuracion.schema';
import type {
  ConfiguracionForm,
  ZonaForm,
} from '../../features/horario/schemas/configuracion.schema';
import type { Configuracion } from '../../features/horario/types';
import { useFormularioModal } from '../../hooks/useFormularioModal';
import { useMutacion } from '../../hooks/useMutacion';
import { guardarConfiguracion, guardarZona } from '../../services/administracion.service';
import { formatearMoneda } from '../../utils/formato';
import { aplicarErrores } from '../../utils/formularios';

const CAMPOS: { campo: keyof ConfiguracionForm; etiqueta: string }[] = [
  { campo: 'corte_pedidos_minutos', etiqueta: 'Corte de pedidos antes del cierre (min)' },
  { campo: 'minutos_sin_pago', etiqueta: 'Cancelar pedidos sin pago tras (min)' },
  { campo: 'duracion_reserva_minutos', etiqueta: 'Duración de una reserva (min)' },
  { campo: 'limite_personas_grupo', etiqueta: 'Grupo grande desde (personas)' },
  { campo: 'cancelacion_reserva_horas', etiqueta: 'Cancelar reserva hasta (horas antes)' },
];

function Parametros({ inicial }: { inicial: Configuracion }) {
  const [general, setGeneral] = useState<string | null>(null);
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isValid, isDirty },
  } = useForm<ConfiguracionForm>({
    resolver: zodResolver(configuracionSchema),
    mode: 'onChange',
    defaultValues: {
      ...inicial,
      pedido_minimo_domicilio: Number(inicial.pedido_minimo_domicilio),
      envio_gratis_desde:
        inicial.envio_gratis_desde === null ? null : Number(inicial.envio_gratis_desde),
    },
  });
  const guardar = useMutacion(guardarConfiguracion, {
    invalidar: [QUERY_KEYS.configuracion],
    exito: 'Configuración guardada.',
  });

  return (
    <form
      noValidate
      className="flex flex-col gap-4"
      onSubmit={handleSubmit((d) => {
        setGeneral(null);
        guardar.mutate(
          {
            ...d,
            pedido_minimo_domicilio: d.pedido_minimo_domicilio.toFixed(2),
            envio_gratis_desde: d.envio_gratis_desde?.toFixed(2) ?? null,
          },
          { onError: (e) => setGeneral(aplicarErrores(e, setError)) },
        );
      })}
    >
      <FormError mensaje={general} />
      <div className="grid gap-4 md:grid-cols-2">
        {CAMPOS.map(({ campo, etiqueta }) => (
          <Input
            key={campo}
            label={etiqueta}
            type="number"
            min={0}
            error={errors[campo]?.message}
            {...register(campo, { valueAsNumber: true })}
          />
        ))}
      </div>
      <fieldset className="grid gap-4 md:grid-cols-2">
        <legend className="mb-2 font-semibold">Entrega a domicilio</legend>
        <div className="md:col-span-2">
          <Checkbox label="Ofrecer entrega a domicilio" {...register('entrega_domicilio')} />
        </div>
        <Input
          label="Pedido mínimo a domicilio"
          type="number"
          step="0.01"
          min={0}
          error={errors.pedido_minimo_domicilio?.message}
          {...register('pedido_minimo_domicilio', { valueAsNumber: true })}
        />
        <Input
          label="Envío gratis desde (vacío = nunca)"
          type="number"
          step="0.01"
          min={0}
          error={errors.envio_gratis_desde?.message}
          {...register('envio_gratis_desde', { setValueAs: numeroONulo })}
        />
      </fieldset>
      <div>
        <Button type="submit" disabled={!isValid || !isDirty} cargando={guardar.isPending}>
          Guardar parámetros
        </Button>
      </div>
    </form>
  );
}

const ZONA_VACIA: ZonaForm = { nombre: '', costo: 0, activa: true };

function Zonas() {
  const consulta = useZonas();
  const modal = useFormularioModal<ZonaForm, ZonaEnvio>(zonaSchema, ZONA_VACIA);
  const { register, handleSubmit, formState } = modal.form;
  const guardar = useMutacion(
    (d: ZonaForm) => guardarZona({ ...d, costo: d.costo.toFixed(2) }, modal.editando?.uuid),
    {
      invalidar: [QUERY_KEYS.configuracion],
      exito: 'Zona guardada.',
      alTerminar: modal.cerrar,
    },
  );

  return (
    <section aria-labelledby="t-zonas" className="flex flex-col gap-3">
      <div className="flex items-center justify-between gap-2">
        <h2 id="t-zonas" className="text-lg font-semibold">
          Zonas de envío
        </h2>
        <Button size="sm" onClick={() => modal.abrir(null)}>
          Nueva zona
        </Button>
      </div>
      <QueryState
        consulta={consulta}
        vacio={(z) => z.length === 0}
        textoVacio="Aún no hay zonas de envío."
      >
        {(zonas) => (
          <Table
            titulo="Zonas de envío"
            filas={zonas}
            claveFila={(z) => z.uuid}
            columnas={[
              { clave: 'nombre', encabezado: 'Zona', celda: (z) => z.nombre },
              {
                clave: 'costo',
                encabezado: 'Costo',
                celda: (z) => formatearMoneda(z.costo),
                numerica: true,
              },
              {
                clave: 'activa',
                encabezado: 'Estado',
                celda: (z) => (
                  <Badge tono={z.activa ? 'success' : 'neutral'}>
                    {z.activa ? 'Activa' : 'Inactiva'}
                  </Badge>
                ),
              },
              {
                clave: 'acciones',
                encabezado: 'Acciones',
                celda: (z) => (
                  <Button
                    size="sm"
                    variant="secondary"
                    onClick={() =>
                      modal.abrir(z, { nombre: z.nombre, costo: Number(z.costo), activa: z.activa })
                    }
                  >
                    Editar
                  </Button>
                ),
              },
            ]}
          />
        )}
      </QueryState>
      <FormModal
        abierto={modal.abierto}
        titulo={modal.editando ? 'Editar zona' : 'Nueva zona'}
        onCerrar={modal.cerrar}
        onSubmit={handleSubmit((d) => guardar.mutate(d, { onError: modal.fallo }))}
        errorGeneral={modal.errorGeneral}
        valido={formState.isValid}
        enviando={guardar.isPending}
      >
        <Input label="Nombre" error={formState.errors.nombre?.message} {...register('nombre')} />
        <Input
          label="Costo"
          type="number"
          step="0.01"
          min={0}
          error={formState.errors.costo?.message}
          {...register('costo', { valueAsNumber: true })}
        />
        <Checkbox label="Activa" {...register('activa')} />
      </FormModal>
    </section>
  );
}

/** Parámetros de operación y entrega a domicilio (Administrador). */
export default function ConfiguracionPage() {
  const consulta = useConfiguracion();
  return (
    <>
      <PageHeader titulo="Configuración" />
      <div className="flex max-w-3xl flex-col gap-10">
        <QueryState consulta={consulta}>{(c) => <Parametros inicial={c} />}</QueryState>
        <Zonas />
      </div>
    </>
  );
}
