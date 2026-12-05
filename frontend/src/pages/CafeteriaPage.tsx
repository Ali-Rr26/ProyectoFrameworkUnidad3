import { Link, useParams } from 'react-router';
import { PageHeader } from '../components/layout/PageHeader';
import { EmptyState, ErrorState, Spinner } from '../components/ui';
import { MESSAGES } from '../constants/messages.constants';
import { ROUTES } from '../constants/routes.constants';
import { EstadoApertura } from '../features/empresas/components/EstadoApertura';
import { useEmpresa } from '../features/empresas/hooks/useEmpresa';
import { CODIGOS_ERROR } from '../constants/api.constants';
import { codigoDeError, mensajeDeError } from '../utils/errores';

/** Cabecera de la cafetería con su estado de apertura; el catálogo se agrega en la Fase 7. */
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
    <PageHeader
      titulo={data.nombre}
      descripcion={
        <div className="flex flex-col gap-2">
          {data.direccion && <span>{data.direccion}</span>}
          <EstadoApertura horario={data.horario} zona={data.zona_horaria} />
        </div>
      }
    />
  );
}
