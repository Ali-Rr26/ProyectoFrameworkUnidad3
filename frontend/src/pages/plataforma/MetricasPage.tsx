import { useState } from 'react';
import { PageHeader } from '../../components/layout/PageHeader';
import { Badge, Button, QueryState, Table } from '../../components/ui';
import { useMetricas } from '../../features/plataforma/hooks/usePlataforma';
import { FiltroPeriodo } from '../../features/reportes/components/FiltroPeriodo';
import { useToast } from '../../hooks/useToast';
import type { Periodo } from '../../services/administracion.service';
import { descargarArchivo } from '../../utils/descargar';
import { mensajeDeError } from '../../utils/errores';
import { formatearMoneda } from '../../utils/formato';

/** Totales por empresa en el periodo (Superadmin). */
export default function MetricasPage() {
  const [periodo, setPeriodo] = useState<Periodo>({});
  const consulta = useMetricas(periodo);
  const { mostrar } = useToast();

  return (
    <>
      <PageHeader
        titulo="Métricas globales"
        acciones={
          <Button
            variant="secondary"
            onClick={() =>
              descargarArchivo('/plataforma/reportes/empresas', 'reporte-empresas.csv', {
                ...periodo,
                formato: 'csv',
              }).catch((e: unknown) => mostrar(mensajeDeError(e), 'danger'))
            }
          >
            Exportar CSV
          </Button>
        }
      />
      <div className="flex flex-col gap-6">
        <FiltroPeriodo periodo={periodo} onCambiar={setPeriodo} />
        <QueryState consulta={consulta} vacio={(f) => f.length === 0}>
          {(filas) => (
            <Table
              titulo="Métricas por empresa"
              filas={filas}
              claveFila={(f) => f.slug}
              columnas={[
                { clave: 'nombre', encabezado: 'Empresa', celda: (f) => f.nombre },
                {
                  clave: 'activa',
                  encabezado: 'Estado',
                  celda: (f) => (
                    <Badge tono={f.activa ? 'success' : 'danger'}>
                      {f.activa ? 'Activa' : 'Suspendida'}
                    </Badge>
                  ),
                },
                {
                  clave: 'pedidos',
                  encabezado: 'Pedidos',
                  celda: (f) => f.pedidos,
                  numerica: true,
                },
                {
                  clave: 'ventas',
                  encabezado: 'Ventas',
                  celda: (f) => formatearMoneda(f.ventas),
                  numerica: true,
                },
                {
                  clave: 'reservas',
                  encabezado: 'Reservas',
                  celda: (f) => f.reservas,
                  numerica: true,
                },
                {
                  clave: 'no_asistio',
                  encabezado: 'No asistió',
                  celda: (f) => f.no_asistio,
                  numerica: true,
                },
              ]}
            />
          )}
        </QueryState>
      </div>
    </>
  );
}
