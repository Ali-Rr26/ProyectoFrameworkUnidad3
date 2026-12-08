import { useState } from 'react';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button, FormModal, QueryState, Select } from '../../components/ui';
import type { OpcionSelect } from '../../components/ui';
import { QUERY_KEYS } from '../../constants/query-keys.constants';
import { TablaUsuarios } from '../../features/personal/components/TablaUsuarios';
import { UsuarioCampos } from '../../features/personal/components/UsuarioCampos';
import { ROLES_PLATAFORMA } from '../../features/personal/roles';
import {
  USUARIO_VACIO,
  usuarioPlataformaSchema,
} from '../../features/personal/schemas/usuario.schema';
import type { UsuarioPlataformaForm } from '../../features/personal/schemas/usuario.schema';
import {
  useEmpresasPlataforma,
  useUsuariosPlataforma,
} from '../../features/plataforma/hooks/usePlataforma';
import { useFormularioModal } from '../../hooks/useFormularioModal';
import { useMutacion } from '../../hooks/useMutacion';
import {
  cambiarEstadoUsuarioPlataforma,
  crearUsuarioPlataforma,
} from '../../services/plataforma.service';

/** Máximo que acepta el backend por página; alcanza para el selector de empresas. */
const EMPRESAS_POR_PAGINA = 100;

/** Superadmin: usuarios de todas las empresas; alta con rol y empresa destino. */
export default function UsuariosPlataformaPage() {
  const [pagina, setPagina] = useState(1);
  const [empresa, setEmpresa] = useState('');
  const consulta = useUsuariosPlataforma({ page: pagina, empresa: empresa || undefined });
  const empresas = useEmpresasPlataforma(1, EMPRESAS_POR_PAGINA);
  const lista = empresas.data?.data ?? [];
  const opciones: OpcionSelect[] = lista.map((e) => ({
    valor: e.uuid,
    etiqueta: e.activa ? e.nombre : `${e.nombre} (suspendida)`,
  }));
  // Solo se crea personal en empresas activas.
  const opcionesAlta: OpcionSelect[] = lista
    .filter((e) => e.activa)
    .map((e) => ({ valor: e.uuid, etiqueta: e.nombre }));
  const modal = useFormularioModal<UsuarioPlataformaForm, true>(usuarioPlataformaSchema, {
    ...USUARIO_VACIO,
    empresa: '',
  });
  const { register, handleSubmit, formState } = modal.form;
  const crear = useMutacion(
    (d: UsuarioPlataformaForm) => crearUsuarioPlataforma({ ...d, telefono: d.telefono || null }),
    {
      invalidar: [QUERY_KEYS.plataformaUsuarios],
      exito: (u) => `Usuario ${u.nombre} creado.`,
      alTerminar: modal.cerrar,
    },
  );

  return (
    <>
      <PageHeader
        titulo="Usuarios"
        acciones={<Button onClick={() => modal.abrir(true)}>Nuevo usuario</Button>}
      />
      <div className="mb-4 max-w-sm">
        <Select
          label="Empresa"
          placeholder="Todas las empresas"
          opciones={opciones}
          value={empresa}
          onChange={(e) => {
            setEmpresa(e.target.value);
            setPagina(1);
          }}
        />
      </div>
      <QueryState consulta={consulta} vacio={(p) => p.data.length === 0}>
        {(p) => (
          <TablaUsuarios
            titulo="Usuarios"
            pagina={p}
            onPagina={setPagina}
            cambiarEstado={cambiarEstadoUsuarioPlataforma}
            invalidar={QUERY_KEYS.plataformaUsuarios}
            columnasExtra={[
              {
                clave: 'empresa',
                encabezado: 'Empresa',
                celda: (u) => u.empresa?.nombre ?? '—',
              },
            ]}
          />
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
        <Select
          label="Empresa"
          placeholder="Elija una empresa"
          opciones={opcionesAlta}
          error={formState.errors.empresa?.message}
          {...register('empresa')}
        />
        <UsuarioCampos form={modal.form} roles={ROLES_PLATAFORMA} />
      </FormModal>
    </>
  );
}
