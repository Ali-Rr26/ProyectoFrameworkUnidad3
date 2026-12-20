const LOCALE = 'es-EC';
/** 24 h explícito: si no, cada navegador o versión de ICU elige 12 h o 24 h por su cuenta. */
const CICLO_HORA = 'h23';

/** Fecha y hora legibles; con `zona` se muestran en la hora de la cafetería. */
export function formatearFecha(iso: string, zona?: string): string {
  return new Date(iso).toLocaleString(LOCALE, {
    dateStyle: 'medium',
    timeStyle: 'short',
    hourCycle: CICLO_HORA,
    timeZone: zona,
  });
}

export function formatearHora(iso: string, zona?: string): string {
  return new Date(iso).toLocaleTimeString(LOCALE, {
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: CICLO_HORA,
    timeZone: zona,
  });
}

/** Montos en dólares (la API los envía como texto decimal). */
export function formatearMoneda(valor: string | number): string {
  return new Intl.NumberFormat(LOCALE, { style: 'currency', currency: 'USD' }).format(
    Number(valor),
  );
}
