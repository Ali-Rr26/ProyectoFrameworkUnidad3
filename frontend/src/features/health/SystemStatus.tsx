import { MESSAGES } from '../../constants/messages.constants';
import { useHealth } from './hooks/useHealth';

/**
 * Muestra si la API y la base de datos están disponibles.
 * Sirve para comprobar que frontend y backend se comunican (Fase 1).
 */
export function SystemStatus() {
  const { data, isPending, isError, refetch, isFetching } = useHealth();

  if (isPending) {
    return (
      <p role="status" className="text-slate-500">
        {MESSAGES.checkingConnection}
      </p>
    );
  }

  if (isError) {
    return (
      <div role="alert" className="rounded-lg border border-red-200 bg-red-50 p-4 text-red-700">
        <p className="font-semibold">{MESSAGES.apiUnavailableTitle}</p>
        <p className="text-sm">{MESSAGES.apiUnavailableDetail}</p>
        <button
          type="button"
          onClick={() => void refetch()}
          disabled={isFetching}
          className="mt-3 min-h-11 rounded-md bg-primary-hover px-4 text-sm font-medium text-white disabled:opacity-60"
        >
          {MESSAGES.retry}
        </button>
      </div>
    );
  }

  const databaseOk = data.database === 'ok';

  return (
    <dl className="grid grid-cols-2 gap-2 rounded-lg border border-slate-200 bg-white p-4 text-sm">
      <dt className="text-slate-500">API</dt>
      <dd className="font-medium text-green-700">{MESSAGES.available}</dd>
      <dt className="text-slate-500">Base de datos</dt>
      <dd className={databaseOk ? 'font-medium text-green-700' : 'font-medium text-red-700'}>
        {databaseOk ? MESSAGES.available : MESSAGES.unavailable}
      </dd>
    </dl>
  );
}
