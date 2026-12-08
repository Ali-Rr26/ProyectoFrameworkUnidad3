import { useState } from 'react';
import { Link } from 'react-router';
import {
  Button,
  Checkbox,
  ConfirmModal,
  EstadoBadge,
  Pagination,
  QueryState,
  Select,
  Table,
} from '../../../components/ui';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { ROUTES } from '../../../constants/routes.constants';
import { useAuth } from '../../../hooks/useAuth';
import { tieneAlguno } from '../../../hooks/useCan';
import { useMutacion } from '../../../hooks/useMutacion';
import { ejecutarAccionPedido } from '../../../services/pedidos.service';
import { formatearMoneda } from '../../../utils/formato';
import { accionesPedido } from '../acciones';
import type { DefinicionAccion } from '../acciones';
import { usePedidos } from '../hooks/usePedidos';
import type { Pedido } from '../types';
import { AccionesPedido } from './AccionesPedido';

const ESTADOS = [
  { valor: '', etiqueta: 'Todos' },
  { valor: 'listo', etiqueta: 'Listos para salir' },
  { valor: 'en_camino', etiqueta: 'En camino' },
  { valor: 'entregado', etiqueta: 'Entregados' },
];

interface Lote {
  accion: DefinicionAccion;
  pedidos: Pedido[];
}

/**
 * Repartidor: sus pedidos asignados (el backend filtra por `repartidor_id`), selección
 * múltiple y cambio de estado en lote con las mismas transiciones que el tablero.
 */
export function EntregasRepartidor() {
  const { usuario } = useAuth();
  const [estado, setEstado] = useState('');
  const [pagina, setPagina] = useState(1);
  const [seleccion, setSeleccion] = useState<Set<string>>(new Set());
  const [lote, setLote] = useState<Lote | null>(null);
  const consulta = usePedidos({ estado: estado || undefined, page: pagina, per_page: 50 });
  const filas = consulta.data?.data ?? [];
  const elegidos = filas.filter((p) => seleccion.has(p.uuid));

  // Acciones sin motivo que el usuario puede ejecutar, agrupadas con sus pedidos aplicables.
  const lotes = new Map<string, Lote>();
  for (const p of elegidos) {
    for (const a of accionesPedido(p)) {
      if (a.motivo || !tieneAlguno(usuario, a.permisos)) continue;
      const grupo = lotes.get(a.accion) ?? { accion: a, pedidos: [] };
      grupo.pedidos.push(p);
      lotes.set(a.accion, grupo);
    }
  }

  const ejecutar = useMutacion(
    async ({ accion, pedidos }: Lote) => {
      const r = await Promise.allSettled(
        pedidos.map((p) => ejecutarAccionPedido(p.uuid, accion.accion)),
      );
      return { ok: r.filter((x) => x.status === 'fulfilled').length, total: r.length };
    },
    {
      invalidar: [QUERY_KEYS.pedidos],
      exito: ({ ok, total }) =>
        ok === total
          ? `${ok} ${ok === 1 ? 'pedido actualizado' : 'pedidos actualizados'}.`
          : `${ok} de ${total} pedidos actualizados; revise los restantes.`,
      alTerminar: () => {
        setLote(null);
        setSeleccion(new Set());
      },
    },
  );

  const alternar = (uuid: string) =>
    setSeleccion((s) => {
      const nueva = new Set(s);
      if (nueva.has(uuid)) nueva.delete(uuid);
      else nueva.add(uuid);
      return nueva;
    });
  const todos = filas.length > 0 && elegidos.length === filas.length;

  return (
    <>
      <div className="mb-4 flex flex-wrap items-end gap-4">
        <div className="w-full sm:w-60">
          <Select
            label="Estado"
            value={estado}
            opciones={ESTADOS}
            onChange={(e) => {
              setEstado(e.target.value);
              setPagina(1);
              setSeleccion(new Set());
            }}
          />
        </div>
        <Checkbox
          label="Seleccionar todos"
          checked={todos}
          disabled={filas.length === 0}
          onChange={() => setSeleccion(todos ? new Set() : new Set(filas.map((p) => p.uuid)))}
        />
      </div>

      {elegidos.length > 0 && (
        <div
          role="region"
          aria-label="Acciones para los pedidos seleccionados"
          className="sticky top-0 z-10 mb-4 flex flex-wrap items-center gap-2 rounded-lg border border-border bg-surface p-3"
        >
          <span className="me-auto text-sm font-medium">
            {elegidos.length} {elegidos.length === 1 ? 'seleccionado' : 'seleccionados'}
          </span>
          {[...lotes.values()].map((l) => (
            <Button
              key={l.accion.accion}
              size="sm"
              variant={l.accion.peligro ? 'danger' : 'primary'}
              onClick={() => setLote(l)}
            >
              {l.accion.etiqueta} ({l.pedidos.length})
            </Button>
          ))}
          {lotes.size === 0 && (
            <span className="text-sm text-text-muted">Sin acciones comunes disponibles.</span>
          )}
        </div>
      )}

      <QueryState consulta={consulta} vacio={(p) => p.data.length === 0}>
        {(p) => (
          <>
            <Table
              titulo="Mis entregas"
              filas={p.data}
              claveFila={(x) => x.uuid}
              columnas={[
                {
                  clave: 'sel',
                  encabezado: 'Seleccionar',
                  celda: (x) => (
                    <Checkbox
                      label={`Seleccionar pedido ${x.codigo}`}
                      etiquetaOculta
                      checked={seleccion.has(x.uuid)}
                      onChange={() => alternar(x.uuid)}
                    />
                  ),
                },
                {
                  clave: 'codigo',
                  encabezado: 'Pedido',
                  celda: (x) => (
                    <Link
                      to={ROUTES.app.pedido(x.uuid)}
                      className="font-mono font-semibold text-link underline"
                    >
                      {x.codigo}
                    </Link>
                  ),
                },
                {
                  clave: 'cliente',
                  encabezado: 'Cliente',
                  celda: (x) => (
                    <>
                      {x.cliente?.nombre}
                      {x.direccion_entrega?.telefono && (
                        <a
                          href={`tel:${x.direccion_entrega.telefono}`}
                          className="block text-sm text-link underline"
                        >
                          {x.direccion_entrega.telefono}
                        </a>
                      )}
                    </>
                  ),
                },
                {
                  clave: 'direccion',
                  encabezado: 'Dirección',
                  celda: (x) =>
                    x.direccion_entrega && (
                      <>
                        {x.direccion_entrega.calle}
                        {x.direccion_entrega.referencia && (
                          <span className="block text-sm text-text-muted">
                            {x.direccion_entrega.referencia}
                          </span>
                        )}
                      </>
                    ),
                },
                {
                  clave: 'estado',
                  encabezado: 'Estado',
                  celda: (x) => <EstadoBadge estado={x.estado} etiqueta={x.estado_etiqueta} />,
                },
                {
                  clave: 'total',
                  encabezado: 'Total',
                  numerica: true,
                  celda: (x) => formatearMoneda(x.total),
                },
                {
                  clave: 'acciones',
                  encabezado: 'Acciones',
                  celda: (x) => <AccionesPedido pedido={x} />,
                },
              ]}
            />
            <Pagination
              pagina={p.meta.current_page}
              ultima={p.meta.last_page}
              onCambiar={(n) => {
                setPagina(n);
                setSeleccion(new Set());
              }}
            />
          </>
        )}
      </QueryState>

      <ConfirmModal
        abierto={lote !== null}
        titulo={`${lote?.accion.etiqueta ?? ''}: ${lote?.pedidos.length ?? 0} pedidos`}
        textoConfirmar={lote?.accion.etiqueta}
        peligro={lote?.accion.peligro}
        cargando={ejecutar.isPending}
        onConfirmar={() => lote && ejecutar.mutate(lote)}
        onCerrar={() => setLote(null)}
      >
        <p>{lote?.pedidos.map((x) => x.codigo).join(', ')}</p>
      </ConfirmModal>
    </>
  );
}
