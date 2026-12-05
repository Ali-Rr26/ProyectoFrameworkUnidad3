/** Se emite cuando la API responde 401 (sesión vencida o cerrada en otro lugar). */
export const EVENTO_SESION_EXPIRADA = 'sesion:expirada';

/** Códigos del contrato de error (`App\Enums\CodigoError`) que la interfaz distingue. */
export const CODIGOS_ERROR = {
  noEncontrado: 'NO_ENCONTRADO',
} as const;
