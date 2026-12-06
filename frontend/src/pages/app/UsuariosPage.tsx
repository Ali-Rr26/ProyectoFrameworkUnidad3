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
  Select,
  Table,
} from '../../components/ui';
import { QUERY_KEYS } from '../../constants/query-keys.constants';
import { useUsuarios } from '../../features/personal/hooks/useUsuarios';
import { usuarioSchema } from '../../features/personal/schemas/usuario.schema';
import type { UsuarioForm } from '../../features/personal/schemas/usuario.schema';
import type { Usuario } from '../../features/personal/types';
import { useAuth } from '../../hooks/useAuth';
import { useFormularioModal } from '../../hooks/useFormularioModal';
import { useMutacion } from '../../hooks/useMutacion';
import { cambiarEstadoUsuario, crearUsuario } from '../../services/administracion.service';

/** Roles que el Administrador puede asignar (el backend valida con `slugsAsignablesPor`). */
const ROLES = [
  { valor: 'operador', etiqueta: 'Operador' },
  { valor: 'supervisor', etiqueta: 'Supervisor' },
  { valor: 'repartidor', etiqueta: 'Repartidor' },
];
const VACIO: UsuarioForm = {
  nombre: '',
  email: '',
  telefono: '',
  rol: '',
  password: '',
  password_confirmation: '',
};

export default function UsuariosPage() {
  const [pagina, setPagina] = useState(1);
  const consulta = useUsuarios(pagina);
  const { usuario: yo } = useAuth();
  const modal = useFormularioModal<UsuarioForm, true>(usuarioSchema, VACIO);
  const [cambiando, setCambiando] = useState<Usuario | null>(null);
  const { register, handleSubmit, formState } = modal.form;
  const crear = useMutacion(
    (d: UsuarioForm) => crearUsuario({ ...d, telefono: d.telefono || null }),
    {
      invalidar: [QUERY_KEYS.usuarios],
      exito: 'Usuario creado.',
      alTerminar: modal.cerrar,
    },
  );
  const estado = useMutacion((u: Usuario) => cambiarEstadoUsuario(u.uuid, !u.activo), {
    invalidar: [QUERY_KEYS.usuarios],
    exito: (u) => `${u.nombre}: ${u.activo ? 'activado' : 'desactivado'}.`,
    alTerminar: () => setCambiando(null),
  });

  return (
    <>
      <PageHeader
        titulo="Personal"
        acciones={<Button onClick={() => modal.abrir(true)}>Nuevo usuario</Button>}
      />
      <QueryState consulta={consulta} vacio={(p) => p.data.length === 0}>
        {(p) => (
          <>
            <Table
              titulo="Personal"
              filas={p.data}
              claveFila={(u) => u.uuid}
              columnas={[
                { clave: 'nombre', encabezado: 'Nombre', celda: (u) => u.nombre },
                { clave: 'email', encabezado: 'Correo', celda: (u) => u.email },
                { clave: 'rol', encabezado: 'Rol', celda: (u) => u.rol?.nombre },
                {
                  clave: 'activo',
                  encabezado: 'Estado',
                  celda: (u) => (
                    <Badge tono={u.activo ? 'success' : 'neutral'}>
                      {u.activo ? 'Activo' : 'Inactivo'}
                    </Badge>
                  ),
                },
                {
                  clave: 'acciones',
                  encabezado: 'Acciones',
                  celda: (u) =>
                    u.uuid !== yo?.uuid && (
                      <Button
                        size="sm"
                        variant={u.activo ? 'danger' : 'secondary'}
                        onClick={() => setCambiando(u)}
                      >
                        {u.activo ? 'Desactivar' : 'Activar'}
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
        titulo="Nuevo usuario"
        onCerrar={modal.cerrar}
        onSubmit={handleSubmit((d) => crear.mutate(d, { onError: modal.fallo }))}
        errorGeneral={modal.errorGeneral}
        valido={formState.isValid}
        enviando={crear.isPending}
      >
        <Input label="Nombre" error={formState.errors.nombre?.message} {...register('nombre')} />
        <Input
          label="Correo"
          type="email"
          error={formState.errors.email?.message}
          {...register('email')}
        />
        <div className="grid gap-4 md:grid-cols-2">
          <Input
            label="Teléfono (opcional)"
            type="tel"
            error={formState.errors.telefono?.message}
            {...register('telefono')}
          />
          <Select
            label="Rol"
            placeholder="Elija un rol"
            opciones={ROLES}
            error={formState.errors.rol?.message}
            {...register('rol')}
          />
          <Input
            label="Contraseña"
            type="password"
            autoComplete="new-password"
            error={formState.errors.password?.message}
            {...register('password')}
          />
          <Input
            label="Confirmar contraseña"
            type="password"
            autoComplete="new-password"
            error={formState.errors.password_confirmation?.message}
            {...register('password_confirmation')}
          />
        </div>
      </FormModal>
      <ConfirmModal
        abierto={cambiando !== null}
        titulo={cambiando?.activo ? 'Desactivar usuario' : 'Activar usuario'}
        peligro={cambiando?.activo}
        cargando={estado.isPending}
        onConfirmar={() => cambiando && estado.mutate(cambiando)}
        onCerrar={() => setCambiando(null)}
      >
        <p>
          {cambiando?.nombre} ({cambiando?.email})
        </p>
      </ConfirmModal>
    </>
  );
}
