import { useState } from 'react';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button, FormModal, QueryState } from '../../components/ui';
import { QUERY_KEYS } from '../../constants/query-keys.constants';
import { TablaUsuarios } from '../../features/personal/components/TablaUsuarios';
import { UsuarioCampos } from '../../features/personal/components/UsuarioCampos';
import { useUsuarios } from '../../features/personal/hooks/useUsuarios';
import { ROLES_PERSONAL } from '../../features/personal/roles';
import { USUARIO_VACIO, usuarioSchema } from '../../features/personal/schemas/usuario.schema';
import type { UsuarioForm } from '../../features/personal/schemas/usuario.schema';
import { useFormularioModal } from '../../hooks/useFormularioModal';
import { useMutacion } from '../../hooks/useMutacion';
import { cambiarEstadoUsuario, crearUsuario } from '../../services/administracion.service';

/** Personal de la empresa (Administrador). */
export default function UsuariosPage() {
  const [pagina, setPagina] = useState(1);
  const consulta = useUsuarios(pagina);
  const modal = useFormularioModal<UsuarioForm, true>(usuarioSchema, USUARIO_VACIO);
  const { handleSubmit, formState } = modal.form;
  const crear = useMutacion(
    (d: UsuarioForm) => crearUsuario({ ...d, telefono: d.telefono || null }),
    { invalidar: [QUERY_KEYS.usuarios], exito: 'Usuario creado.', alTerminar: modal.cerrar },
  );

  return (
    <>
      <PageHeader
        titulo="Personal"
        acciones={<Button onClick={() => modal.abrir(true)}>Nuevo usuario</Button>}
      />
      <QueryState consulta={consulta} vacio={(p) => p.data.length === 0}>
        {(p) => (
          <TablaUsuarios
            titulo="Personal"
            pagina={p}
            onPagina={setPagina}
            cambiarEstado={cambiarEstadoUsuario}
            invalidar={QUERY_KEYS.usuarios}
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
        <UsuarioCampos form={modal.form} roles={ROLES_PERSONAL} />
      </FormModal>
    </>
  );
}
