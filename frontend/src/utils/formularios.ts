import type { FieldValues, Path, UseFormSetError } from 'react-hook-form';
import { erroresDeCampo, mensajeDeError } from './errores';

/**
 * Asigna los errores 422 de Laravel a los campos (`setError`) y devuelve el mensaje
 * general para mostrar arriba del formulario. Los campos anidados (`dias.0.cierre`)
 * coinciden con los nombres de React Hook Form.
 */
export function aplicarErrores<T extends FieldValues>(
  error: unknown,
  setError: UseFormSetError<T>,
): string {
  for (const [campo, mensaje] of Object.entries(erroresDeCampo(error))) {
    setError(campo as Path<T>, { type: 'server', message: mensaje });
  }
  return mensajeDeError(error);
}
