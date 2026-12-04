import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { MESSAGES } from '../../constants/messages.constants';
import { afterEach, describe, expect, it, vi } from 'vitest';
import * as healthService from '../../services/health.service';
import { SystemStatus } from './SystemStatus';

function renderWithClient(ui: ReactNode) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } });
  return render(<QueryClientProvider client={client}>{ui}</QueryClientProvider>);
}

describe('SystemStatus', () => {
  afterEach(() => vi.restoreAllMocks());

  it('muestra API y base de datos disponibles', async () => {
    vi.spyOn(healthService, 'getHealth').mockResolvedValue({
      status: 'ok',
      database: 'ok',
      time: '2026-12-04T00:00:00Z',
    });

    renderWithClient(<SystemStatus />);

    expect(await screen.findAllByText(MESSAGES.available)).toHaveLength(2);
  });

  it('muestra un error claro si la API no responde', async () => {
    vi.spyOn(healthService, 'getHealth').mockRejectedValue(new Error('Network Error'));

    renderWithClient(<SystemStatus />);

    expect(await screen.findByRole('alert')).toHaveTextContent(MESSAGES.apiUnavailableTitle);
    expect(screen.getByRole('button', { name: MESSAGES.retry })).toBeEnabled();
  });
});
