import type { UseQueryResult } from '@tanstack/react-query';
import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { MESSAGES } from '../../constants/messages.constants';
import { QueryState } from './QueryState';

const consulta = (parcial: Partial<UseQueryResult<string[]>>) =>
  ({
    isPending: false,
    isError: false,
    isFetching: false,
    refetch: vi.fn(),
    ...parcial,
  }) as UseQueryResult<string[]>;

describe('QueryState', () => {
  it('cargando', () => {
    render(<QueryState consulta={consulta({ isPending: true })}>{() => null}</QueryState>);
    expect(screen.getByRole('status')).toBeInTheDocument();
  });

  it('error con reintentar', () => {
    render(
      <QueryState consulta={consulta({ isError: true, error: new Error('x') })}>
        {() => null}
      </QueryState>,
    );
    expect(screen.getByRole('alert')).toBeInTheDocument();
    expect(screen.getByRole('button', { name: MESSAGES.retry })).toBeInTheDocument();
  });

  it('vacío y contenido', () => {
    const { rerender } = render(
      <QueryState consulta={consulta({ data: [] })} vacio={(d) => d.length === 0}>
        {(d) => <p>{d.join()}</p>}
      </QueryState>,
    );
    expect(screen.getByText(MESSAGES.sinResultados)).toBeInTheDocument();

    rerender(
      <QueryState consulta={consulta({ data: ['café'] })} vacio={(d) => d.length === 0}>
        {(d) => <p>{d.join()}</p>}
      </QueryState>,
    );
    expect(screen.getByText('café')).toBeInTheDocument();
  });
});
