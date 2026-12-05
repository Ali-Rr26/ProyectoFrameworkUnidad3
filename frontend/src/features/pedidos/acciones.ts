import { PERMISOS } from '../../constants/permisos.constants';
import type { Permiso } from '../../constants/permisos.constants';
import type { AccionPedido } from '../../services/pedidos.service';
import type { Pedido } from './types';

export interface DefinicionAccion {
  accion: AccionPedido;
  etiqueta: string;
  permisos: Permiso[];
  /** Confirmar con motivo (spec §1.3) o solo confirmar (irreversible). */
  motivo?: boolean;
  peligro?: boolean;
}

const PROCESAR = [PERMISOS.pedidosProcesar];
const CANCELAR: DefinicionAccion = {
  accion: 'cancelar',
  etiqueta: 'Cancelar',
  permisos: [PERMISOS.pedidosCancelarConfirmados],
  motivo: true,
  peligro: true,
};

/** Acciones del personal según el estado (mismas transiciones que `EstadoPedido::siguientes`). */
export function accionesPedido(pedido: Pedido): DefinicionAccion[] {
  switch (pedido.estado) {
    case 'pendiente':
      return [
        { accion: 'confirmar', etiqueta: 'Confirmar', permisos: PROCESAR },
        { accion: 'cancelar', etiqueta: 'Cancelar', permisos: PROCESAR, peligro: true },
      ];
    case 'confirmado':
      return [{ accion: 'preparar', etiqueta: 'Preparar', permisos: PROCESAR }, CANCELAR];
    case 'en_preparacion':
      return [{ accion: 'listo', etiqueta: 'Marcar listo', permisos: PROCESAR }, CANCELAR];
    case 'listo':
      return pedido.tipo_entrega === 'domicilio'
        ? [
            {
              accion: 'en-camino',
              etiqueta: 'Enviar',
              permisos: [...PROCESAR, PERMISOS.pedidosRepartir],
            },
          ]
        : [{ accion: 'entregar', etiqueta: 'Entregar', permisos: PROCESAR }];
    case 'en_camino':
      return [
        {
          accion: 'entregar',
          etiqueta: 'Entregado',
          permisos: [...PROCESAR, PERMISOS.pedidosRepartir],
        },
        CANCELAR,
      ];
    case 'entregado':
      return [
        {
          accion: 'anular',
          etiqueta: 'Anular',
          permisos: [PERMISOS.pedidosAnular],
          motivo: true,
          peligro: true,
        },
      ];
    default:
      return [];
  }
}
