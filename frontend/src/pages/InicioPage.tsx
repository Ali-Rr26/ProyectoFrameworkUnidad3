import { Link } from 'react-router';
import { PageHeader } from '../components/layout/PageHeader';
import { EmptyState, ErrorState, Spinner } from '../components/ui';
import { MESSAGES } from '../constants/messages.constants';
import { ROUTES } from '../constants/routes.constants';
import { useEmpresas } from '../features/empresas/hooks/useEmpresas';
import { mensajeDeError } from '../utils/errores';

export default function InicioPage() {
  const { data, isPending, isError, error, refetch, isFetching } = useEmpresas();

  return (
    <>
      <PageHeader titulo={MESSAGES.cafeteriasTitulo} />
      {isPending ? (
        <Spinner />
      ) : isError ? (
        <ErrorState
          mensaje={mensajeDeError(error)}
          onReintentar={() => void refetch()}
          reintentando={isFetching}
        />
      ) : data.length === 0 ? (
        <EmptyState titulo={MESSAGES.cafeteriasSinDatos} />
      ) : (
        <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {data.map((e) => (
            <li key={e.uuid}>
              <Link
                to={ROUTES.cafeteria(e.slug)}
                className="flex h-full flex-col gap-1 rounded-lg border border-border bg-surface p-4 hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
              >
                <span className="truncate font-semibold text-text" title={e.nombre}>
                  {e.nombre}
                </span>
                {e.direccion && <span className="text-sm text-text-muted">{e.direccion}</span>}
                {e.telefono && <span className="text-sm text-text-muted">{e.telefono}</span>}
              </Link>
            </li>
          ))}
        </ul>
      )}
    </>
  );
}
