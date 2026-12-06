import { useState } from 'react';
import { Input, Pagination, QueryState, Table } from '../../../components/ui';
import type { Periodo } from '../../../services/administracion.service';
import { formatearFecha } from '../../../utils/formato';
import { useAuditoria } from '../hooks/useReportes';
import { FiltroPeriodo } from './FiltroPeriodo';

function Cambios({
  antes,
  despues,
}: {
  antes: Record<string, unknown> | null;
  despues: Record<string, unknown> | null;
}) {
  const claves = [...new Set([...Object.keys(antes ?? {}), ...Object.keys(despues ?? {})])];
  if (claves.length === 0) return <>—</>;
  return (
    <ul className="text-xs">
      {claves.map((c) => (
        <li key={c} className="break-words">
          <span className="font-medium">{c}</span>: {JSON.stringify(antes?.[c] ?? null)} →{' '}
          {JSON.stringify(despues?.[c] ?? null)}
        </li>
      ))}
    </ul>
  );
}

/** Auditoría (empresa o plataforma): quién, qué, cuándo, antes/después e IP (spec §4.9.5). */
export function TablaAuditoria({ url, conEmpresa = false }: { url: string; conEmpresa?: boolean }) {
  const [periodo, setPeriodo] = useState<Periodo>({});
  const [accion, setAccion] = useState('');
  const [pagina, setPagina] = useState(1);
  const consulta = useAuditoria(url, { ...periodo, accion: accion || undefined, page: pagina });

  return (
    <div className="flex flex-col gap-4">
      <FiltroPeriodo periodo={periodo} onCambiar={(p) => (setPeriodo(p), setPagina(1))} />
      <div className="md:max-w-sm">
        <Input
          label="Acción exacta (p. ej. pedido_cancelado)"
          value={accion}
          onChange={(e) => (setAccion(e.target.value.trim()), setPagina(1))}
        />
      </div>
      <QueryState
        consulta={consulta}
        vacio={(p) => p.data.length === 0}
        textoVacio="Sin registros en el periodo."
      >
        {(p) => (
          <>
            <Table
              titulo="Auditoría"
              filas={p.data}
              claveFila={(r) => r.uuid}
              columnas={[
                { clave: 'fecha', encabezado: 'Fecha', celda: (r) => formatearFecha(r.fecha) },
                ...(conEmpresa
                  ? [
                      {
                        clave: 'empresa',
                        encabezado: 'Empresa',
                        celda: (r: (typeof p.data)[number]) => r.empresa?.nombre ?? '—',
                      },
                    ]
                  : []),
                {
                  clave: 'usuario',
                  encabezado: 'Usuario',
                  celda: (r) => r.usuario?.nombre ?? 'Sistema',
                },
                { clave: 'accion', encabezado: 'Acción', celda: (r) => r.accion },
                { clave: 'entidad', encabezado: 'Entidad', celda: (r) => r.entidad ?? '—' },
                {
                  clave: 'cambios',
                  encabezado: 'Cambios',
                  celda: (r) => <Cambios antes={r.antes} despues={r.despues} />,
                },
                { clave: 'ip', encabezado: 'IP', celda: (r) => r.ip ?? '—' },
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
    </div>
  );
}
