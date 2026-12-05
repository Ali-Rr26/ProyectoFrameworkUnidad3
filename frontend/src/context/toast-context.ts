import { createContext } from 'react';

export type TonoToast = 'success' | 'danger' | 'info';

export interface ToastContextValue {
  mostrar: (mensaje: string, tono?: TonoToast) => void;
}

export const ToastContext = createContext<ToastContextValue | null>(null);
