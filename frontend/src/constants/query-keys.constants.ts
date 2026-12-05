/** Claves de TanStack Query. Única fuente: no escribir arreglos literales en los hooks. */
export const QUERY_KEYS = {
  health: ['health'],
  empresas: ['empresas'],
  empresa: (slug: string) => ['empresas', slug] as const,
} as const;
