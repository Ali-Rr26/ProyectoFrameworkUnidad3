import type { ReactNode } from 'react';

export interface Columna<T> {
  clave: string;
  encabezado: string;
  celda: (fila: T) => ReactNode;
  /** Alineación de números/montos a la derecha. */
  numerica?: boolean;
}

interface TableProps<T> {
  columnas: Columna<T>[];
  filas: T[];
  claveFila: (fila: T) => string;
  titulo: string;
}

/** Tabla en md+ y tarjetas en móvil (reglas/07): única tabla del proyecto. */
export function Table<T>({ columnas, filas, claveFila, titulo }: TableProps<T>) {
  return (
    <>
      <ul aria-label={titulo} className="flex flex-col gap-3 md:hidden">
        {filas.map((fila) => (
          <li key={claveFila(fila)} className="rounded-lg border border-border bg-surface p-4">
            <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
              {columnas.map((c) => (
                <div key={c.clave} className="contents">
                  <dt className="text-text-muted">{c.encabezado}</dt>
                  <dd className="min-w-0 text-end break-words text-text">{c.celda(fila)}</dd>
                </div>
              ))}
            </dl>
          </li>
        ))}
      </ul>

      <div className="hidden overflow-x-auto rounded-lg border border-border bg-surface md:block">
        <table className="w-full text-sm">
          <caption className="sr-only">{titulo}</caption>
          <thead className="bg-surface-alt text-start text-text-muted">
            <tr>
              {columnas.map((c) => (
                <th
                  key={c.clave}
                  scope="col"
                  className={`px-4 py-3 font-medium ${c.numerica ? 'text-end' : 'text-start'}`}
                >
                  {c.encabezado}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {filas.map((fila) => (
              <tr key={claveFila(fila)} className="border-t border-border hover:bg-surface-alt">
                {columnas.map((c) => (
                  <td
                    key={c.clave}
                    className={`px-4 py-3 text-text ${c.numerica ? 'text-end tabular-nums' : ''}`}
                  >
                    {c.celda(fila)}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </>
  );
}
