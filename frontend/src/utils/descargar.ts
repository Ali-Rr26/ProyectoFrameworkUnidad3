import { api } from '../services/api';

/** Descarga un archivo protegido (PDF, CSV, comprobante) con la sesión actual. */
export async function descargarArchivo(
  url: string,
  nombre: string,
  params?: object,
): Promise<void> {
  const { data } = await api.get<Blob>(url, { params, responseType: 'blob' });
  const enlace = document.createElement('a');
  enlace.href = URL.createObjectURL(data);
  enlace.download = nombre;
  enlace.click();
  URL.revokeObjectURL(enlace.href);
}

/** Abre un archivo protegido en otra pestaña (comprobantes de transferencia). */
export async function abrirArchivo(url: string): Promise<void> {
  const { data } = await api.get<Blob>(url, { responseType: 'blob' });
  window.open(URL.createObjectURL(data), '_blank', 'noopener');
}
