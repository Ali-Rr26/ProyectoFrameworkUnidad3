import { useState } from 'react';
import { PageHeader } from '../../components/layout/PageHeader';
import { Badge, Button, Input, Pagination, QueryState, Table } from '../../components/ui';
import { QUERY_KEYS } from '../../constants/query-keys.constants';
import { useProductos } from '../../features/catalogo/hooks/useCatalogo';
import type { Producto } from '../../features/catalogo/types';
import { useMutacion } from '../../hooks/useMutacion';
import { cambiarDisponibilidad } from '../../services/catalogo.service';

function Stock({ producto }: { producto: Producto }) {
  const [valor, setValor] = useState(producto.stock?.toString() ?? '');
  const guardar = useMutacion(
    () => cambiarDisponibilidad(producto.uuid, { stock: valor === '' ? null : Number(valor) }),
    {
      invalidar: [QUERY_KEYS.catalogo],
      exito: 'Stock actualizado.',
    },
  );
  return (
    <div className="flex items-center gap-2">
      <Input
        label={`Stock de ${producto.nombre}`}
        etiquetaOculta
        type="number"
        min={0}
        className="w-24"
        value={valor}
        onChange={(e) => setValor(e.target.value)}
      />
      <Button
        size="sm"
        variant="secondary"
        cargando={guardar.isPending}
        onClick={() => guardar.mutate(undefined)}
      >
        Guardar
      </Button>
    </div>
  );
}

/** Disponibilidad del día (Supervisor): agotar/reactivar productos y ajustar stock. */
export default function DisponibilidadPage() {
  const [pagina, setPagina] = useState(1);
  const [buscar, setBuscar] = useState('');
  const consulta = useProductos({ page: pagina, buscar: buscar || undefined });
  const alternar = useMutacion(
    (p: Producto) => cambiarDisponibilidad(p.uuid, { disponible: !p.disponible }),
    {
      invalidar: [QUERY_KEYS.catalogo],
      exito: (p) => `${p.nombre}: ${p.disponible ? 'disponible' : 'no disponible'}.`,
    },
  );

  return (
    <>
      <PageHeader titulo="Disponibilidad del día" />
      <div className="mb-4 md:max-w-sm">
        <Input
          label="Buscar producto"
          type="search"
          value={buscar}
          onChange={(e) => (setBuscar(e.target.value), setPagina(1))}
        />
      </div>
      <QueryState consulta={consulta} vacio={(p) => p.data.length === 0}>
        {(p) => (
          <>
            <Table
              titulo="Productos"
              filas={p.data}
              claveFila={(f) => f.uuid}
              columnas={[
                { clave: 'nombre', encabezado: 'Producto', celda: (f) => f.nombre },
                {
                  clave: 'estado',
                  encabezado: 'Estado',
                  celda: (f) => (
                    <Badge tono={f.agotado ? 'danger' : 'success'}>
                      {f.agotado ? 'No disponible' : 'Disponible'}
                    </Badge>
                  ),
                },
                {
                  clave: 'stock',
                  encabezado: 'Stock',
                  celda: (f) => <Stock key={`${f.uuid}-${f.stock}`} producto={f} />,
                },
                {
                  clave: 'accion',
                  encabezado: 'Acción',
                  celda: (f) => (
                    <Button
                      size="sm"
                      variant={f.disponible ? 'danger' : 'primary'}
                      cargando={alternar.isPending && alternar.variables?.uuid === f.uuid}
                      onClick={() => alternar.mutate(f)}
                    >
                      {f.disponible ? 'Marcar agotado' : 'Reactivar'}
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
    </>
  );
}
