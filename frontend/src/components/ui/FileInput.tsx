import { useId, useState } from 'react';

interface FileInputProps {
  label: string;
  accept: string;
  maxBytes: number;
  onCambiar: (archivo: File | null) => void;
}

/** Selector de archivo con validación de tamaño (el tipo lo valida también el backend). */
export function FileInput({ label, accept, maxBytes, onCambiar }: FileInputProps) {
  const id = useId();
  const [error, setError] = useState<string | null>(null);

  return (
    <div className="flex flex-col gap-1">
      <label htmlFor={id} className="text-sm font-medium">
        {label}
      </label>
      <input
        id={id}
        type="file"
        accept={accept}
        aria-describedby={error ? `${id}-error` : undefined}
        aria-invalid={error ? true : undefined}
        className="min-h-11 rounded-md border border-border-input bg-surface p-2 text-text"
        onChange={(e) => {
          const archivo = e.target.files?.[0] ?? null;
          const excede = archivo !== null && archivo.size > maxBytes;
          setError(excede ? `El archivo supera ${Math.round(maxBytes / 1024 / 1024)} MB.` : null);
          onCambiar(excede ? null : archivo);
        }}
      />
      {error && (
        <p id={`${id}-error`} role="alert" className="text-sm text-danger">
          {error}
        </p>
      )}
    </div>
  );
}
