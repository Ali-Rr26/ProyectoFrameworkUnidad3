import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { MESSAGES } from '../../../constants/messages.constants';
import { EstadoApertura } from './EstadoApertura';

const zona = 'America/Guayaquil';

describe('EstadoApertura', () => {
  it('abierto: muestra la hora de cierre de la cafetería', () => {
    render(
      <EstadoApertura
        zona={zona}
        horario={{
          abierto: true,
          acepta_pedidos: true,
          cierra_a: '2026-12-05T19:00:00-05:00',
          proxima_apertura: null,
        }}
      />,
    );
    expect(screen.getByText(MESSAGES.abierto)).toBeInTheDocument();
    expect(screen.getByText(/Cierra a las 19:00/)).toBeInTheDocument();
  });

  it('cerrado: indica la próxima apertura', () => {
    render(
      <EstadoApertura
        zona={zona}
        horario={{
          abierto: false,
          acepta_pedidos: false,
          cierra_a: null,
          proxima_apertura: '2026-12-06T07:00:00-05:00',
        }}
      />,
    );
    expect(screen.getByText(MESSAGES.cerrado)).toBeInTheDocument();
    expect(screen.getByText(/^Abre /)).toBeInTheDocument();
  });
});
