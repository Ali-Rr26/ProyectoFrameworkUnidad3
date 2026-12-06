import { useState } from 'react';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button, QueryState, Table } from '../../components/ui';
import type { Columna } from '../../components/ui';
import { FiltroPeriodo } from '../../features/reportes/components/FiltroPeriodo';
import { useReporte } from '../../features/reportes/hooks/useReportes';
import { useToast } from '../../hooks/useToast';
import type { Periodo } from '../../services/administracion.service';
import { descargarArchivo } from '../../utils/descargar';
import { mensajeDeError } from '../../utils/errores';
import { formatearMoneda } from '../../utils/formato';

type Fila = Record<string, string | number>;

const moneda = (clave: string): Columna<Fila> => ({
  clave,
  encabezado: clave[0].toUpperCase() + clave.slice(1),
  celda: (f) => formatearMoneda(f[clave]),
  numerica: true,
});
const numero = (clave: string, encabezado: string, sufijo = ''): Columna<Fila> => ({
  clave,
  encabezado,
  celda: (f) => `${f[clave]}${sufijo}`,
  numerica: true,
});
const texto = (clave: string, encabezado: string): Columna<Fila> => ({
  clave,
  encabezado,
  celda: (f) => f[clave],
});

const REPORTES: { id: string; titulo: string; columnas: Columna<Fila>[] }[] = [
  {
    id: 'ventas',
    titulo: 'Ventas por día',
    columnas: [
      texto('fecha', 'Fecha'),
      numero('pedidos', 'Pedidos'),
      moneda('subtotal'),
      moneda('envios'),
      moneda('total'),
    ],
  },
  {
    id: 'productos',
    titulo: 'Productos más vendidos',
    columnas: [texto('producto', 'Producto'), numero('cantidad', 'Cantidad'), moneda('importe')],
  },
  {
    id: 'reservas',
    titulo: 'Reservas, ocupación e inasistencias',
    columnas: [
      texto('fecha', 'Fecha'),
      numero('reservas', 'Reservas'),
      numero('personas', 'Personas'),
      numero('no_asistio', 'No asistió'),
      numero('tasa_inasistencia', 'Inasistencia', ' %'),
      numero('ocupacion', 'Ocupación', ' %'),
    ],
  },
];

function Reporte({
  id,
  titulo,
  columnas,
  periodo,
}: (typeof REPORTES)[number] & { periodo: Periodo }) {
  const url = `/app/reportes/${id}`;
  const consulta = useReporte<Fila[]>(url, periodo);
  const { mostrar } = useToast();

  return (
    <section aria-labelledby={`r-${id}`} className="flex flex-col gap-3">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h2 id={`r-${id}`} className="text-lg font-semibold">
          {titulo}
        </h2>
        <Button
          size="sm"
          variant="secondary"
          onClick={() =>
            descargarArchivo(url, `${id}.csv`, { ...periodo, formato: 'csv' }).catch((e: unknown) =>
              mostrar(mensajeDeError(e), 'danger'),
            )
          }
        >
          Exportar CSV
        </Button>
      </div>
      <QueryState
        consulta={consulta}
        vacio={(f) => f.length === 0}
        textoVacio="Sin datos en el periodo."
      >
        {(filas) => (
          <Table
            titulo={titulo}
            filas={filas}
            claveFila={(f) => String(f[columnas[0].clave])}
            columnas={columnas}
          />
        )}
      </QueryState>
    </section>
  );
}

/** Reportes históricos con exportación CSV (Administrador). */
export default function ReportesPage() {
  const [periodo, setPeriodo] = useState<Periodo>({});
  return (
    <>
      <PageHeader titulo="Reportes" />
      <div className="flex flex-col gap-8">
        <FiltroPeriodo periodo={periodo} onCambiar={setPeriodo} />
        {REPORTES.map((r) => (
          <Reporte key={r.id} {...r} periodo={periodo} />
        ))}
      </div>
    </>
  );
}
