import type { QueryKey } from '@tanstack/react-query';
import { useState } from 'react';
import { Badge, Button, ConfirmModal, Pagination, Table } from '../../../components/ui';
import type { Columna } from '../../../components/ui';
import { useAuth } from '../../../hooks/useAuth';
import { useMutacion } from '../../../hooks/useMutacion';
import type { Paginado } from '../../../types/api';
import type { Usuario } from '../types';

interface TablaUsuariosProps {
  titulo: string;
  pagina: Paginado<Usuario>;
  onPagina: (pagina: number) => void;
  cambiarEstado: (uuid: string, activar: boolean) => Promise<Usuario>;
  invalidar: QueryKey;
  /** Columnas adicionales antes de Estado (p. ej. Empresa en plataforma). */
  columnasExtra?: Columna<Usuario>[];
}

/** Listado de usuarios con activar/desactivar confirmado; nadie se desactiva a sí mismo. */
export function TablaUsuarios({
  titulo,
  pagina,
  onPagina,
  cambiarEstado,
  invalidar,
  columnasExtra = [],
}: TablaUsuariosProps) {
  const { usuario: yo } = useAuth();
  const [cambiando, setCambiando] = useState<Usuario | null>(null);
  const estado = useMutacion((u: Usuario) => cambiarEstado(u.uuid, !u.activo), {
    invalidar: [invalidar],
    exito: (u) => `${u.nombre}: ${u.activo ? 'activado' : 'desactivado'}.`,
    alTerminar: () => setCambiando(null),
  });

  return (
    <>
      <Table
        titulo={titulo}
        filas={pagina.data}
        claveFila={(u) => u.uuid}
        columnas={[
          { clave: 'nombre', encabezado: 'Nombre', celda: (u) => u.nombre },
          { clave: 'email', encabezado: 'Correo', celda: (u) => u.email },
          { clave: 'rol', encabezado: 'Rol', celda: (u) => u.rol?.nombre },
          ...columnasExtra,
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
        pagina={pagina.meta.current_page}
        ultima={pagina.meta.last_page}
        onCambiar={onPagina}
      />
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
