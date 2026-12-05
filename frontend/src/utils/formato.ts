const LOCALE = 'es-EC';

/** Fecha y hora legibles; con `zona` se muestran en la hora de la cafetería. */
export function formatearFecha(iso: string, zona?: string): string {
  return new Date(iso).toLocaleString(LOCALE, {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: zona,
  });
}

export function formatearHora(iso: string, zona?: string): string {
  return new Date(iso).toLocaleTimeString(LOCALE, {
    hour: '2-digit',
    minute: '2-digit',
    timeZone: zona,
  });
}

/** Montos en dólares (la API los envía como texto decimal). */
export function formatearMoneda(valor: string | number): string {
  return new Intl.NumberFormat(LOCALE, { style: 'currency', currency: 'USD' }).format(
    Number(valor),
  );
}
