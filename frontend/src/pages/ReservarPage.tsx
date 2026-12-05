import { useState } from 'react';
import { useNavigate, useParams } from 'react-router';
import { PageHeader } from '../components/layout/PageHeader';
import { Button, FormError, Input, QueryState, Textarea } from '../components/ui';
import { QUERY_KEYS } from '../constants/query-keys.constants';
import { ROUTES } from '../constants/routes.constants';
import { useEmpresa } from '../features/empresas/hooks/useEmpresa';
import { useDisponibilidad } from '../features/reservas/hooks/useReservas';
import { useMutacion } from '../hooks/useMutacion';
import { crearReserva } from '../services/reservas.service';
import { cn } from '../utils/cn';
import { mensajeDeError } from '../utils/errores';
import { fechaISO, hoyISO } from '../utils/fechas';
import { formatearHora } from '../utils/formato';

/** Nueva reserva: el cliente elige fecha y personas; el backend propone franjas libres. */
export default function ReservarPage() {
  const { slug = '' } = useParams();
  const empresa = useEmpresa(slug);
  const zona = empresa.data?.zona_horaria;
  const [fecha, setFecha] = useState(() => hoyISO(zona));
  const [personas, setPersonas] = useState(2);
  const [inicio, setInicio] = useState<string | null>(null);
  const [notas, setNotas] = useState('');
  const [errorGeneral, setErrorGeneral] = useState<string | null>(null);
  const franjas = useDisponibilidad(slug, fecha, personas);
  const navegar = useNavigate();
  const reservar = useMutacion(
    () => crearReserva(slug, { inicio: inicio ?? '', personas, notas: notas.trim() || undefined }),
    {
      invalidar: [QUERY_KEYS.misReservas, QUERY_KEYS.disponibilidad(slug, fecha, personas)],
      exito: (r) =>
        r.estado === 'pendiente'
          ? 'Reserva enviada: la cafetería debe aprobarla.'
          : 'Reserva confirmada.',
      alTerminar: (r) => navegar(ROUTES.miReserva(r.uuid)),
    },
  );

  return (
    <div className="max-w-3xl">
      <PageHeader titulo="Reservar mesa" descripcion={empresa.data?.nombre} />
      <div className="flex flex-col gap-4">
        <FormError mensaje={errorGeneral} />
        <div className="grid gap-4 md:grid-cols-2">
          <Input
            label="Fecha"
            type="date"
            min={hoyISO(zona)}
            max={fechaISO(59, zona)}
            value={fecha}
            onChange={(e) => {
              setFecha(e.target.value);
              setInicio(null);
            }}
          />
          <Input
            label="Personas"
            type="number"
            min={1}
            max={50}
            value={personas}
            onChange={(e) => {
              setPersonas(Math.max(1, Math.min(50, Number(e.target.value) || 1)));
              setInicio(null);
            }}
          />
        </div>
        <QueryState
          consulta={franjas}
          vacio={(f) => f.length === 0}
          textoVacio="No hay horarios para esa fecha."
        >
          {(lista) => (
            <fieldset>
              <legend className="mb-2 text-sm font-medium">Hora</legend>
              <div className="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6">
                {lista.map((f) => (
                  <button
                    key={f.inicio}
                    type="button"
                    disabled={!f.disponible}
                    aria-pressed={inicio === f.inicio}
                    onClick={() => setInicio(f.inicio)}
                    className={cn(
                      'min-h-11 rounded-md border text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:line-through disabled:opacity-60',
                      inicio === f.inicio
                        ? 'border-primary bg-primary font-semibold text-primary-fg'
                        : 'border-border-input bg-surface text-text',
                    )}
                  >
                    {formatearHora(f.inicio, zona)}
                  </button>
                ))}
              </div>
              {lista.some((f) => f.requiere_aprobacion) && (
                <p className="mt-2 text-sm text-text-muted">
                  Para grupos grandes la cafetería confirma la reserva.
                </p>
              )}
            </fieldset>
          )}
        </QueryState>
        <Textarea
          label="Notas (opcional)"
          maxLength={500}
          value={notas}
          onChange={(e) => setNotas(e.target.value)}
        />
        <Button
          disabled={!inicio}
          cargando={reservar.isPending}
          onClick={() => {
            setErrorGeneral(null);
            reservar.mutate(undefined, { onError: (e) => setErrorGeneral(mensajeDeError(e)) });
          }}
        >
          Reservar
        </Button>
      </div>
    </div>
  );
}
