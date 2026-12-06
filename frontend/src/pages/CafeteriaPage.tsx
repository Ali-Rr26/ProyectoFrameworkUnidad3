import { Link, useParams } from 'react-router';
import { PageHeader } from '../components/layout/PageHeader';
import { EmptyState, ErrorState, Spinner } from '../components/ui';
import { CODIGOS_ERROR } from '../constants/api.constants';
import { MESSAGES } from '../constants/messages.constants';
import { ROUTES } from '../constants/routes.constants';
import { CatalogoEmpresa } from '../features/catalogo/components/CatalogoEmpresa';
import { EstadoApertura } from '../features/empresas/components/EstadoApertura';
import { useEmpresa } from '../features/empresas/hooks/useEmpresa';
import { codigoDeError, mensajeDeError } from '../utils/errores';

const enlaceBoton =
  'inline-flex min-h-11 items-center rounded-md border border-border-input bg-surface px-4 font-medium text-text hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';

/** Cafetería: estado de apertura, catálogo y acceso a reservar mesa. */
export default function CafeteriaPage() {
  const { slug = '' } = useParams();
  const { data, isPending, isError, error, refetch, isFetching } = useEmpresa(slug);

  if (isPending) return <Spinner />;

  if (isError) {
    return codigoDeError(error) === CODIGOS_ERROR.noEncontrado ? (
      <EmptyState
        titulo={MESSAGES.cafeteriaNoEncontrada}
        accion={
          <Link to={ROUTES.inicio} className="text-link underline">
            {MESSAGES.volverInicio}
          </Link>
        }
      />
    ) : (
      <ErrorState
        mensaje={mensajeDeError(error)}
        onReintentar={() => void refetch()}
        reintentando={isFetching}
      />
    );
  }

  return (
    <>
      <PageHeader
        titulo={data.nombre}
        descripcion={
          <div className="flex flex-col gap-2">
            {data.direccion && <span>{data.direccion}</span>}
            <EstadoApertura horario={data.horario} zona={data.zona_horaria} />
          </div>
        }
        acciones={
          <Link to={ROUTES.reservar(data.slug)} className={enlaceBoton}>
            Reservar mesa
          </Link>
        }
      />
      <CatalogoEmpresa
        empresa={{ slug: data.slug, nombre: data.nombre }}
        aceptaPedidos={data.horario.acepta_pedidos}
      />
    </>
  );
}
