import { screen } from '@testing-library/react';
import { Route, Routes } from 'react-router';
import { describe, expect, it } from 'vitest';
import { MESSAGES } from '../constants/messages.constants';
import { PERMISOS } from '../constants/permisos.constants';
import { ROUTES } from '../constants/routes.constants';
import { perfil, renderConApp } from '../test/utils';
import { RequireAuth } from './RequireAuth';
import { RequirePermission } from './RequirePermission';

function App() {
  return (
    <Routes>
      <Route path={ROUTES.login} element={<p>Pantalla de ingreso</p>} />
      <Route
        path={ROUTES.app.reportes}
        element={
          <RequireAuth>
            <RequirePermission permisos={PERMISOS.reportesCompletos}>
              <p>Reportes completos</p>
            </RequirePermission>
          </RequireAuth>
        }
      />
    </Routes>
  );
}

describe('rutas protegidas', () => {
  it('sin sesión redirige al ingreso', () => {
    renderConApp(<App />, { ruta: ROUTES.app.reportes });
    expect(screen.getByText('Pantalla de ingreso')).toBeInTheDocument();
  });

  it('sin el permiso muestra «sin acceso»', () => {
    renderConApp(<App />, {
      ruta: ROUTES.app.reportes,
      usuario: perfil('supervisor', [PERMISOS.reportesOperativos]),
    });
    expect(screen.getByText(MESSAGES.sinAcceso)).toBeInTheDocument();
    expect(screen.queryByText('Reportes completos')).not.toBeInTheDocument();
  });

  it('con el permiso muestra la pantalla', () => {
    renderConApp(<App />, {
      ruta: ROUTES.app.reportes,
      usuario: perfil('administrador', [PERMISOS.reportesCompletos]),
    });
    expect(screen.getByText('Reportes completos')).toBeInTheDocument();
  });
});
