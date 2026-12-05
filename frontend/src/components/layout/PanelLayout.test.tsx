import { screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { PERMISOS } from '../../constants/permisos.constants';
import { perfil, renderConApp } from '../../test/utils';
import { PanelLayout } from './PanelLayout';

describe('PanelLayout', () => {
  it('el menú lateral muestra solo lo que permiten los permisos', () => {
    renderConApp(<PanelLayout />, {
      usuario: perfil('operador', [PERMISOS.pedidosVerTodos, PERMISOS.pagosVerificar]),
    });

    const nav = screen.getAllByRole('navigation', { name: 'Secciones' }).at(-1);
    if (!nav) throw new Error('Sin menú');
    expect(
      within(nav)
        .getAllByRole('link')
        .map((a) => a.textContent),
    ).toEqual(['Pedidos', 'Pagos']);
  });
});
