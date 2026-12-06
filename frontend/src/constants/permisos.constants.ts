/** Permisos de `App\Enums\Permiso` (los envía GET /api/auth/me). */
export const PERMISOS = {
  catalogoGestionar: 'catalogo.gestionar',
  disponibilidadGestionar: 'disponibilidad.gestionar',
  pedidosCrear: 'pedidos.crear',
  pedidosVerPropios: 'pedidos.ver_propios',
  pedidosVerTodos: 'pedidos.ver_todos',
  pedidosProcesar: 'pedidos.procesar',
  pedidosCancelarConfirmados: 'pedidos.cancelar_confirmados',
  pedidosAnular: 'pedidos.anular',
  pedidosRepartir: 'pedidos.repartir',
  pagosVerificar: 'pagos.verificar',
  pagosReembolsar: 'pagos.reembolsar',
  reservasCrear: 'reservas.crear',
  reservasVerPropias: 'reservas.ver_propias',
  reservasVerTodas: 'reservas.ver_todas',
  reservasGestionar: 'reservas.gestionar',
  reservasAprobar: 'reservas.aprobar',
  usuariosVer: 'usuarios.ver',
  usuariosGestionar: 'usuarios.gestionar',
  reportesOperativos: 'reportes.operativos',
  reportesCompletos: 'reportes.completos',
  configuracionGestionar: 'configuracion.gestionar',
  auditoriaOperaciones: 'auditoria.operaciones',
  empresasGestionar: 'empresas.gestionar',
  plataformaReportes: 'plataforma.reportes',
} as const;

export type Permiso = (typeof PERMISOS)[keyof typeof PERMISOS];
