/** Preferencia de tema (spec 5.8). La clave se repite en el script de index.html. */
export const TEMA_STORAGE_KEY = 'tema';

export const TEMAS = ['claro', 'oscuro', 'sistema'] as const;

export type Tema = (typeof TEMAS)[number];

export const TEMA_ETIQUETAS: Record<Tema, string> = {
  claro: 'Tema claro',
  oscuro: 'Tema oscuro',
  sistema: 'Tema del sistema',
};
