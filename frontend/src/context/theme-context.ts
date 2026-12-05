import { createContext } from 'react';
import type { Tema } from '../constants/theme.constants';

export interface ThemeContextValue {
  tema: Tema;
  oscuro: boolean;
  cambiarTema: (tema: Tema) => void;
}

export const ThemeContext = createContext<ThemeContextValue | null>(null);
