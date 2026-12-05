/** Rutas de la SPA: única fuente para enlaces y el router. */
export const ROUTES = {
  inicio: '/',
  cafeteria: (slug: string) => `/cafeterias/${slug}`,
  cafeteriaPatron: '/cafeterias/:slug',
  estado: '/estado',
} as const;
