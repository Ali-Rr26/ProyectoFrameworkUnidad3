import { useContext } from 'react';
import { ThemeContext } from '../context/theme-context';
import type { ThemeContextValue } from '../context/theme-context';

export function useTheme(): ThemeContextValue {
  const contexto = useContext(ThemeContext);
  if (!contexto) throw new Error('useTheme debe usarse dentro de <ThemeProvider>');
  return contexto;
}
