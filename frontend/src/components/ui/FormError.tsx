/** Mensaje general de un formulario (p. ej. credenciales inválidas). */
export function FormError({ mensaje }: { mensaje: string | null }) {
  if (!mensaje) return null;
  return (
    <p role="alert" className="rounded-md border border-danger bg-surface p-3 text-sm text-danger">
      {mensaje}
    </p>
  );
}
