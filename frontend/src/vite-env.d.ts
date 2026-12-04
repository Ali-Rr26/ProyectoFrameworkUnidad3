/// <reference types="vite/client" />

interface ImportMetaEnv {
  /** Prefijo de la API. Vacío = mismo origen (proxy de Vite / proxy inverso). */
  readonly VITE_API_URL?: string;
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}
