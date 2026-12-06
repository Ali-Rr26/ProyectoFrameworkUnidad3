import { useState } from 'react';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button, Checkbox, FormError, Input, QueryState } from '../../components/ui';
import { QUERY_KEYS } from '../../constants/query-keys.constants';
import { CierresEspeciales } from '../../features/horario/components/CierresEspeciales';
import { useHorario } from '../../features/horario/hooks/useHorario';
import type { DiaHorario } from '../../features/horario/types';
import { useMutacion } from '../../hooks/useMutacion';
import { guardarHorario } from '../../services/administracion.service';
import { erroresDeCampo, mensajeDeError } from '../../utils/errores';

const DIAS = ['', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

function Editor({ inicial }: { inicial: DiaHorario[] }) {
  const [dias, setDias] = useState(inicial);
  const [errores, setErrores] = useState<Record<string, string>>({});
  const [general, setGeneral] = useState<string | null>(null);
  const guardar = useMutacion(() => guardarHorario(dias), {
    invalidar: [QUERY_KEYS.horario],
    exito: 'Horario guardado.',
  });
  const cambiar = (i: number, cambios: Partial<DiaHorario>) =>
    setDias((d) => d.map((x, j) => (j === i ? { ...x, ...cambios } : x)));

  return (
    <div className="flex max-w-2xl flex-col gap-4">
      <FormError mensaje={general} />
      {dias.map((d, i) => (
        <fieldset
          key={d.dia_semana}
          className="grid items-end gap-3 rounded-lg border border-border bg-surface p-3 sm:grid-cols-[8rem_1fr_1fr]"
        >
          <legend className="sr-only">{DIAS[d.dia_semana]}</legend>
          <Checkbox
            label={DIAS[d.dia_semana]}
            checked={d.activo}
            onChange={(e) => cambiar(i, { activo: e.target.checked })}
          />
          <Input
            label="Apertura"
            type="time"
            disabled={!d.activo}
            value={d.apertura}
            error={errores[`dias.${i}.apertura`]}
            onChange={(e) => cambiar(i, { apertura: e.target.value })}
          />
          <Input
            label="Cierre"
            type="time"
            disabled={!d.activo}
            value={d.cierre}
            error={errores[`dias.${i}.cierre`]}
            onChange={(e) => cambiar(i, { cierre: e.target.value })}
          />
        </fieldset>
      ))}
      <Button
        cargando={guardar.isPending}
        onClick={() => {
          setErrores({});
          setGeneral(null);
          guardar.mutate(undefined, {
            onError: (e) => {
              setErrores(erroresDeCampo(e));
              setGeneral(mensajeDeError(e));
            },
          });
        }}
      >
        Guardar horario
      </Button>
    </div>
  );
}

/** Horario semanal de atención (Administrador). */
export default function HorarioPage() {
  const consulta = useHorario();
  return (
    <>
      <PageHeader titulo="Horario de atención" />
      <div className="flex flex-col gap-10">
        <QueryState consulta={consulta}>{(dias) => <Editor inicial={dias} />}</QueryState>
        <CierresEspeciales />
      </div>
    </>
  );
}
