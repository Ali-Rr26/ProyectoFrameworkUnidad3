/** Utilidades compartidas por Input y Select. */
export const CLASES_CAMPO =
  'min-h-11 w-full rounded-md border border-border-input bg-surface px-3 text-text placeholder:text-text-muted focus:outline-none focus:ring-2 focus:ring-ring disabled:opacity-60 aria-[invalid=true]:border-danger';

export function describedBy(id: string, error?: string, ayuda?: string): string | undefined {
  if (error) return `${id}-error`;
  return ayuda ? `${id}-ayuda` : undefined;
}
