import type { DatosTarjeta, NuevoPedido, Pedido } from '../features/pedidos/types';
import type { Pago } from '../features/pagos/types';
import { enviar, idempotencia, obtenerDatos, obtenerPagina } from './http';

// Cliente
export const crearPedido = (slug: string, datos: NuevoPedido, clave: string) =>
  enviar<Pedido>(
    'post',
    `/cliente/empresas/${encodeURIComponent(slug)}/pedidos`,
    datos,
    idempotencia(clave),
  );
export const listarMisPedidos = (page: number) =>
  obtenerPagina<Pedido>('/cliente/pedidos', { page });
export const obtenerMiPedido = (uuid: string) => obtenerDatos<Pedido>(`/cliente/pedidos/${uuid}`);
export const cancelarMiPedido = (uuid: string) =>
  enviar<Pedido>('post', `/cliente/pedidos/${uuid}/cancelar`);
export const pagarConTarjeta = (uuid: string, tarjeta: DatosTarjeta) =>
  enviar<Pedido>('post', `/cliente/pedidos/${uuid}/pago/tarjeta`, tarjeta, idempotencia());
export function subirComprobante(uuid: string, archivo: File) {
  const datos = new FormData();
  datos.append('comprobante', archivo);
  return enviar<Pedido>('post', `/cliente/pedidos/${uuid}/pago/comprobante`, datos);
}

// Personal
export type AccionPedido =
  'confirmar' | 'preparar' | 'listo' | 'en-camino' | 'entregar' | 'cancelar' | 'anular';

export const listarPedidos = (params: {
  estado?: string;
  tipo_entrega?: string;
  codigo?: string;
  page?: number;
  per_page?: number;
}) => obtenerPagina<Pedido>('/app/pedidos', params);
export const obtenerPedido = (uuid: string) => obtenerDatos<Pedido>(`/app/pedidos/${uuid}`);
export const ejecutarAccionPedido = (uuid: string, accion: AccionPedido, motivo?: string) =>
  enviar<Pedido>('post', `/app/pedidos/${uuid}/${accion}`, motivo ? { motivo } : undefined);
export const asignarRepartidor = (uuid: string, repartidor: string) =>
  enviar<Pedido>('post', `/app/pedidos/${uuid}/repartidor`, { repartidor });

export const listarPagos = (estado: string, page: number) =>
  obtenerPagina<Pago>('/app/pagos', { estado, page });
export const resolverPago = (
  uuid: string,
  accion: 'aprobar' | 'rechazar' | 'reembolsar',
  motivo?: string,
) => enviar<Pago>('post', `/app/pagos/${uuid}/${accion}`, motivo ? { motivo } : undefined);
