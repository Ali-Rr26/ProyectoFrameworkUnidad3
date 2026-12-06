import type {
  Categoria,
  Direccion,
  Mesa,
  OpcionesEntrega,
  Producto,
} from '../features/catalogo/types';
import type { Franja } from '../features/reservas/types';
import { enviar, obtenerDatos, obtenerPagina } from './http';

const publico = (slug: string) => `/public/empresas/${encodeURIComponent(slug)}`;

export const listarCategoriasPublicas = (slug: string) =>
  obtenerDatos<Categoria[]>(`${publico(slug)}/categorias`);
export const listarProductosPublicos = (
  slug: string,
  params: { categoria?: string; buscar?: string; page?: number },
) => obtenerPagina<Producto>(`${publico(slug)}/productos`, { per_page: 24, ...params });
export const obtenerOpcionesEntrega = (slug: string) =>
  obtenerDatos<OpcionesEntrega>(`${publico(slug)}/entrega`);
export const consultarDisponibilidad = (slug: string, fecha: string, personas: number) =>
  obtenerDatos<Franja[]>(`${publico(slug)}/disponibilidad`, { fecha, personas });

// Administración del catálogo (personal de la empresa).
export const listarCategorias = () =>
  obtenerPagina<Categoria>('/app/categorias', { per_page: 100 });
export const guardarCategoria = (datos: Partial<Categoria>, uuid?: string) =>
  enviar<Categoria>(
    uuid ? 'put' : 'post',
    uuid ? `/app/categorias/${uuid}` : '/app/categorias',
    datos,
  );
export const eliminarCategoria = (uuid: string) =>
  enviar<null>('delete', `/app/categorias/${uuid}`);
export const listarProductos = (params: { page?: number; buscar?: string }) =>
  obtenerPagina<Producto>('/app/productos', { per_page: 20, ...params });
export const guardarProducto = (datos: Record<string, unknown>, uuid?: string) =>
  enviar<Producto>(
    uuid ? 'put' : 'post',
    uuid ? `/app/productos/${uuid}` : '/app/productos',
    datos,
  );
export const eliminarProducto = (uuid: string) => enviar<null>('delete', `/app/productos/${uuid}`);
export const cambiarDisponibilidad = (
  uuid: string,
  datos: { disponible?: boolean; stock?: number | null },
) => enviar<Producto>('patch', `/app/productos/${uuid}/disponibilidad`, datos);

export const listarMesas = () => obtenerPagina<Mesa>('/app/mesas', { per_page: 100 });
export const guardarMesa = (datos: Partial<Mesa>, uuid?: string) =>
  enviar<Mesa>(uuid ? 'put' : 'post', uuid ? `/app/mesas/${uuid}` : '/app/mesas', datos);
export const eliminarMesa = (uuid: string) => enviar<null>('delete', `/app/mesas/${uuid}`);

// Direcciones del cliente (entrega a domicilio).
export const listarDirecciones = () => obtenerDatos<Direccion[]>('/cliente/direcciones');
export const crearDireccion = (datos: Omit<Direccion, 'uuid'>) =>
  enviar<Direccion>('post', '/cliente/direcciones', datos);

export function subirImagenProducto(uuid: string, archivo: File) {
  const datos = new FormData();
  datos.append('imagen', archivo);
  return enviar<Producto>('post', `/app/productos/${uuid}/imagen`, datos);
}
export const eliminarImagenProducto = (uuid: string) =>
  enviar<Producto>('delete', `/app/productos/${uuid}/imagen`);
