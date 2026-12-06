/** Fecha `YYYY-MM-DD` de hoy en una zona horaria (por defecto la del navegador). */
export function hoyISO(zona?: string): string {
  return new Intl.DateTimeFormat('en-CA', { timeZone: zona }).format(new Date());
}

/** `YYYY-MM-DD` desplazado `dias` desde hoy. */
export function fechaISO(dias: number, zona?: string): string {
  return new Intl.DateTimeFormat('en-CA', { timeZone: zona }).format(
    new Date(Date.now() + dias * 86_400_000),
  );
}
