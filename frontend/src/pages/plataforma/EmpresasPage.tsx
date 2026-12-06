import { useState } from 'react';
import { PageHeader } from '../../components/layout/PageHeader';
import {
  Badge,
  Button,
  ConfirmModal,
  FormModal,
  Input,
  Pagination,
  QueryState,
  Table,
} from '../../components/ui';
import { QUERY_KEYS } from '../../constants/query-keys.constants';
import { useEmpresasPlataforma } from '../../features/plataforma/hooks/usePlataforma';
import { empresaSchema } from '../../features/plataforma/schemas/empresa.schema';
import type { EmpresaForm } from '../../features/plataforma/schemas/empresa.schema';
import type { Empresa } from '../../features/plataforma/types';
import { useFormularioModal } from '../../hooks/useFormularioModal';
import { useMutacion } from '../../hooks/useMutacion';
import { cambiarEstadoEmpresa, crearEmpresa } from '../../services/plataforma.service';

const VACIA: EmpresaForm = {
  nombre: '',
  slug: '',
  ruc: '',
  email: '',
  telefono: '',
  direccion: '',
  administrador: { nombre: '', email: '', password: '', password_confirmation: '' },
};

/** Alta de cafeterías con su Administrador; suspender/reactivar (Superadmin). */
export default function EmpresasPage() {
  const [pagina, setPagina] = useState(1);
  const consulta = useEmpresasPlataforma(pagina);
  const modal = useFormularioModal<EmpresaForm, true>(empresaSchema, VACIA);
  const [cambiando, setCambiando] = useState<Empresa | null>(null);
  const { register, handleSubmit, formState } = modal.form;
  const e = formState.errors;
  const invalidar = [QUERY_KEYS.plataforma, QUERY_KEYS.empresas];
  const crear = useMutacion(
    (d: EmpresaForm) =>
      crearEmpresa({ ...d, telefono: d.telefono || null, direccion: d.direccion || null }),
    {
      invalidar,
      exito: (x) => `Empresa ${x.nombre} creada.`,
      alTerminar: modal.cerrar,
    },
  );
  const estado = useMutacion((x: Empresa) => cambiarEstadoEmpresa(x.uuid, !x.activa), {
    invalidar,
    exito: (x) => `${x.nombre}: ${x.activa ? 'reactivada' : 'suspendida'}.`,
    alTerminar: () => setCambiando(null),
  });

  return (
    <>
      <PageHeader
        titulo="Empresas"
        acciones={<Button onClick={() => modal.abrir(true)}>Nueva empresa</Button>}
      />
      <QueryState consulta={consulta} vacio={(p) => p.data.length === 0}>
        {(p) => (
          <>
            <Table
              titulo="Empresas"
              filas={p.data}
              claveFila={(x) => x.uuid}
              columnas={[
                { clave: 'nombre', encabezado: 'Nombre', celda: (x) => x.nombre },
                { clave: 'slug', encabezado: 'Slug', celda: (x) => x.slug },
                { clave: 'ruc', encabezado: 'RUC', celda: (x) => x.ruc },
                {
                  clave: 'activa',
                  encabezado: 'Estado',
                  celda: (x) => (
                    <Badge tono={x.activa ? 'success' : 'danger'}>
                      {x.activa ? 'Activa' : 'Suspendida'}
                    </Badge>
                  ),
                },
                {
                  clave: 'acciones',
                  encabezado: 'Acciones',
                  celda: (x) => (
                    <Button
                      size="sm"
                      variant={x.activa ? 'danger' : 'secondary'}
                      onClick={() => setCambiando(x)}
                    >
                      {x.activa ? 'Suspender' : 'Reactivar'}
                    </Button>
                  ),
                },
              ]}
            />
            <Pagination
              pagina={p.meta.current_page}
              ultima={p.meta.last_page}
              onCambiar={setPagina}
            />
          </>
        )}
      </QueryState>
      <FormModal
        abierto={modal.abierto}
        titulo="Nueva empresa"
        onCerrar={modal.cerrar}
        onSubmit={handleSubmit((d) => crear.mutate(d, { onError: modal.fallo }))}
        errorGeneral={modal.errorGeneral}
        valido={formState.isValid}
        enviando={crear.isPending}
      >
        <div className="grid gap-4 md:grid-cols-2">
          <Input label="Nombre" error={e.nombre?.message} {...register('nombre')} />
          <Input label="Slug (URL)" error={e.slug?.message} {...register('slug')} />
          <Input label="RUC" inputMode="numeric" error={e.ruc?.message} {...register('ruc')} />
          <Input label="Correo" type="email" error={e.email?.message} {...register('email')} />
          <Input
            label="Teléfono (opcional)"
            type="tel"
            error={e.telefono?.message}
            {...register('telefono')}
          />
          <Input
            label="Dirección (opcional)"
            error={e.direccion?.message}
            {...register('direccion')}
          />
        </div>
        <fieldset className="grid gap-4 md:grid-cols-2">
          <legend className="mb-2 font-semibold">Administrador</legend>
          <Input
            label="Nombre"
            error={e.administrador?.nombre?.message}
            {...register('administrador.nombre')}
          />
          <Input
            label="Correo"
            type="email"
            error={e.administrador?.email?.message}
            {...register('administrador.email')}
          />
          <Input
            label="Contraseña"
            type="password"
            autoComplete="new-password"
            error={e.administrador?.password?.message}
            {...register('administrador.password')}
          />
          <Input
            label="Confirmar contraseña"
            type="password"
            autoComplete="new-password"
            error={e.administrador?.password_confirmation?.message}
            {...register('administrador.password_confirmation')}
          />
        </fieldset>
      </FormModal>
      <ConfirmModal
        abierto={cambiando !== null}
        titulo={cambiando?.activa ? 'Suspender empresa' : 'Reactivar empresa'}
        peligro={cambiando?.activa}
        cargando={estado.isPending}
        onConfirmar={() => cambiando && estado.mutate(cambiando)}
        onCerrar={() => setCambiando(null)}
      >
        <p>
          {cambiando?.activa
            ? `Su personal no podrá ingresar y la cafetería dejará de aparecer en el listado público.`
            : `${cambiando?.nombre ?? ''} volverá a operar.`}
        </p>
      </ConfirmModal>
    </>
  );
}
