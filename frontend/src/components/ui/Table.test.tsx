import { render, screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { Table } from './Table';

const filas = [
  { id: '1', producto: 'Café', total: '2.50' },
  { id: '2', producto: 'Té', total: '1.75' },
];

describe('Table', () => {
  it('muestra la misma información como tabla (md+) y como tarjetas (móvil)', () => {
    render(
      <Table
        titulo="Ventas"
        filas={filas}
        claveFila={(f) => f.id}
        columnas={[
          { clave: 'producto', encabezado: 'Producto', celda: (f) => f.producto },
          { clave: 'total', encabezado: 'Total', celda: (f) => f.total, numerica: true },
        ]}
      />,
    );

    expect(within(screen.getByRole('table')).getAllByRole('row')).toHaveLength(3);
    expect(
      within(screen.getByRole('list', { name: 'Ventas' })).getAllByRole('listitem'),
    ).toHaveLength(2);
  });
});
