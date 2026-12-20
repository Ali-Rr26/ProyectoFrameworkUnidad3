import { useState } from 'react';
import { Button, ConfirmModal, QueryState } from '../../../components/ui';
import { PERMISOS } from '../../../constants/permisos.constants';
import type { Permiso } from '../../../constants/permisos.constants';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { useMesasDisponibles } from '../hooks/useReservas';
import { useAuth } from '../../../hooks/useAuth';
import { tieneAlguno } from '../../../hooks/useCan';
import { useMutacion } from '../../../hooks/useMutacion';
import { aprobarReserva, ejecutarAccionReserva } from '../../../services/reservas.service';
import type { AccionReserva } from '../../../services/reservas.service';
import type { Reserva } from '../types';

interface Def {
  accion: AccionReserva | 'aprobar';
  etiqueta: string;
  permisos: Permiso[];
  motivo?: boolean;
  peligro?: boolean;
}

const GESTIONAR = [PERMISOS.reservasGestionar];
const APROBAR = [PERMISOS.reservasAprobar];

function acciones(r: Reserva): Def[] {
  switch (r.estado) {
    case 'pendiente':
      return [
        { accion: 'aprobar', etiqueta: 'Aprobar', permisos: APROBAR },
        {
          accion: 'rechazar',
          etiqueta: 'Rechazar',
          permisos: APROBAR,
          motivo: true,
          peligro: true,
        },
      ];
    case 'confirmada':
      return [
        { accion: 'checkin', etiqueta: 'Check-in', permisos: GESTIONAR },
        { accion: 'no-asistio', etiqueta: 'No asistió', permisos: GESTIONAR, peligro: true },
        {
          accion: 'cancelar',
          etiqueta: 'Cancelar',
          permisos: GESTIONAR,
          motivo: true,
          peligro: true,
        },
      ];
    case 'en_curso':
      return [{ accion: 'completar', etiqueta: 'Completar', permisos: GESTIONAR }];
    default:
      return [];
  }
}

/** Acciones del personal sobre una reserva; aprobar pide elegir mesas libres en su franja. */
export function AccionesReserva({ reserva }: { reserva: Reserva }) {
  const { usuario } = useAuth();
  const [pendiente, setPendiente] = useState<Def | null>(null);
  const [mesas, setMesas] = useState<string[]>([]);
  const aprobando = pendiente?.accion === 'aprobar';
  const listaMesas = useMesasDisponibles(reserva.uuid, aprobando);
  const mutacion = useMutacion(
    ({ def, motivo }: { def: Def; motivo?: string }) =>
      def.accion === 'aprobar'
        ? aprobarReserva(reserva.uuid, mesas)
        : ejecutarAccionReserva(reserva.uuid, def.accion, motivo),
    {
      invalidar: [QUERY_KEYS.reservas],
      exito: (r) => `Reserva ${r.codigo}: ${r.estado_etiqueta}.`,
      alTerminar: () => {
        setPendiente(null);
        setMesas([]);
      },
    },
  );
  const visibles = acciones(reserva).filter((a) => tieneAlguno(usuario, a.permisos));
  if (visibles.length === 0) return null;
  const capacidad = (listaMesas.data ?? [])
    .filter((m) => mesas.includes(m.uuid))
    .reduce((s, m) => s + m.capacidad, 0);
  const alcanza = capacidad >= reserva.personas;

  return (
    <div className="flex flex-wrap gap-2">
      {visibles.map((a) => (
        <Button
          key={a.accion}
          size="sm"
          variant={a.peligro ? 'danger' : 'primary'}
          cargando={mutacion.isPending && mutacion.variables?.def.accion === a.accion}
          onClick={() =>
            a.peligro || a.motivo || a.accion === 'aprobar'
              ? setPendiente(a)
              : mutacion.mutate({ def: a })
          }
        >
          {a.etiqueta}
        </Button>
      ))}
      <ConfirmModal
        abierto={pendiente !== null}
        titulo={`${pendiente?.etiqueta ?? ''} reserva ${reserva.codigo}`}
        pideMotivo={pendiente?.motivo}
        peligro={pendiente?.peligro}
        textoConfirmar={pendiente?.etiqueta}
        cargando={mutacion.isPending}
        bloqueado={aprobando && !alcanza}
        onConfirmar={(motivo) => pendiente && mutacion.mutate({ def: pendiente, motivo })}
        onCerrar={() => {
          setPendiente(null);
          setMesas([]);
        }}
      >
        <p>
          {reserva.personas} personas · {reserva.cliente?.nombre}
        </p>
        {aprobando && (
          <QueryState
            consulta={listaMesas}
            vacio={(l) => l.length === 0}
            textoVacio="No hay mesas libres en esa franja; puede rechazar la reserva."
          >
            {(lista) => (
              <fieldset className="flex flex-col gap-2">
                <legend className="mb-1 text-sm font-medium">Mesas libres en la franja</legend>
                {lista.map((m) => (
                  <label key={m.uuid} className="flex min-h-11 items-center gap-2">
                    <input
                      type="checkbox"
                      className="size-5 accent-primary"
                      checked={mesas.includes(m.uuid)}
                      onChange={(e) =>
                        setMesas((s) =>
                          e.target.checked ? [...s, m.uuid] : s.filter((x) => x !== m.uuid),
                        )
                      }
                    />
                    Mesa {m.numero} ({m.capacidad} personas{m.zona ? ` · ${m.zona}` : ''})
                  </label>
                ))}
                <p
                  aria-live="polite"
                  className={alcanza ? 'text-sm text-success' : 'text-sm text-text-muted'}
                >
                  Capacidad elegida: {capacidad} de {reserva.personas} personas
                </p>
              </fieldset>
            )}
          </QueryState>
        )}
      </ConfirmModal>
    </div>
  );
}
