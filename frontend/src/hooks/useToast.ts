import { useContext } from 'react';
import { ToastContext } from '../context/toast-context';
import type { ToastContextValue } from '../context/toast-context';

export function useToast(): ToastContextValue {
  const contexto = useContext(ToastContext);
  if (!contexto) throw new Error('useToast debe usarse dentro de <ToastProvider>');
  return contexto;
}
