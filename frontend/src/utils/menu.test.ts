import { describe, expect, it } from 'vitest';
import { MENU_CLIENTE, MENU_PERSONAL } from '../constants/navigation.constants';
import { PERMISOS } from '../constants/permisos.constants';
import { ROUTES } from '../constants/routes.constants';
import { perfil } from '../test/utils';
import { inicioPara, menuPara } from './menu';

const etiquetas = (items: { etiqueta: string }[]) => items.map((i) => i.etiqueta);

describe('menú según permisos', () => {
  it('Operador: pedidos, pagos y reservas; nada de administración', () => {
    const operador = perfil('operador', [
      PERMISOS.pedidosVerTodos,
      PERMISOS.pedidosProcesar,
      PERMISOS.pagosVerificar,
      PERMISOS.reservasVerTodas,
      PERMISOS.reservasGestionar,
    ]);
    expect(etiquetas(menuPara(operador, MENU_PERSONAL))).toEqual(['Pedidos', 'Pagos', 'Reservas']);
  });

  it('Supervisor: suma excepciones, disponibilidad, resumen del día y auditoría', () => {
    const supervisor = perfil('supervisor', [
      PERMISOS.pedidosVerTodos,
      PERMISOS.pagosVerificar,
      PERMISOS.reservasVerTodas,
      PERMISOS.reservasAprobar,
      PERMISOS.pagosReembolsar,
      PERMISOS.disponibilidadGestionar,
      PERMISOS.reportesOperativos,
      PERMISOS.auditoriaOperaciones,
    ]);
    const menu = etiquetas(menuPara(supervisor, MENU_PERSONAL));
    expect(menu).toEqual([
      'Pedidos',
      'Pagos',
      'Reservas',
      'Excepciones',
      'Disponibilidad',
      'Resumen del día',
      'Auditoría',
    ]);
    expect(menu).not.toContain('Catálogo');
  });

  it('Repartidor: solo sus pedidos', () => {
    expect(
      etiquetas(menuPara(perfil('repartidor', [PERMISOS.pedidosRepartir]), MENU_PERSONAL)),
    ).toEqual(['Pedidos']);
  });

  it('Superadmin (sin empresa): solo ítems de plataforma aunque tenga permisos de empresa', () => {
    const superadmin = perfil(
      'superadmin',
      [PERMISOS.pedidosVerTodos, PERMISOS.empresasGestionar, PERMISOS.plataformaReportes],
      false,
    );
    expect(etiquetas(menuPara(superadmin, MENU_PERSONAL))).toEqual([
      'Empresas',
      'Métricas globales',
      'Auditoría global',
    ]);
    expect(inicioPara(superadmin, MENU_PERSONAL)).toBe(ROUTES.plataforma.empresas);
  });

  it('Cliente (sin empresa): carrito, pedidos y reservas; inicio en el listado', () => {
    const cliente = perfil(
      'cliente',
      [PERMISOS.pedidosCrear, PERMISOS.pedidosVerPropios, PERMISOS.reservasVerPropias],
      false,
    );
    expect(etiquetas(menuPara(cliente, MENU_CLIENTE))).toEqual([
      'Carrito',
      'Mis pedidos',
      'Mis reservas',
    ]);
    expect(menuPara(cliente, MENU_PERSONAL)).toEqual([]);
    expect(inicioPara(cliente, MENU_PERSONAL)).toBe(ROUTES.inicio);
  });

  it('sin sesión no hay menú', () => {
    expect(menuPara(null, MENU_PERSONAL)).toEqual([]);
  });
});
