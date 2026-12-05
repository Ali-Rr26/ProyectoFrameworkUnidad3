import { useCallback, useEffect, useMemo, useState, useSyncExternalStore } from 'react';
import type { ReactNode } from 'react';
import { TEMAS, TEMA_STORAGE_KEY } from '../constants/theme.constants';
import type { Tema } from '../constants/theme.constants';
import { ThemeContext } from './theme-context';

const CONSULTA_OSCURO = '(prefers-color-scheme: dark)';

function leerTema(): Tema {
  try {
    const guardado = localStorage.getItem(TEMA_STORAGE_KEY);
    return TEMAS.includes(guardado as Tema) ? (guardado as Tema) : 'sistema';
  } catch {
    return 'sistema';
  }
}

function suscribirSistema(avisar: () => void): () => void {
  const consulta = window.matchMedia(CONSULTA_OSCURO);
  consulta.addEventListener('change', avisar);
  return () => consulta.removeEventListener('change', avisar);
}

/** Único lugar que toca la clase `dark` de <html> (spec 5.8). */
export function ThemeProvider({ children }: { children: ReactNode }) {
  const [tema, setTema] = useState<Tema>(leerTema);
  const sistemaOscuro = useSyncExternalStore(
    suscribirSistema,
    () => window.matchMedia(CONSULTA_OSCURO).matches,
    () => false,
  );
  const oscuro = tema === 'oscuro' || (tema === 'sistema' && sistemaOscuro);

  useEffect(() => {
    document.documentElement.classList.toggle('dark', oscuro);
  }, [oscuro]);

  const cambiarTema = useCallback((nuevo: Tema) => {
    setTema(nuevo);
    try {
      localStorage.setItem(TEMA_STORAGE_KEY, nuevo);
    } catch {
      // Almacenamiento no disponible (modo privado): el tema dura solo la sesión.
    }
  }, []);

  const valor = useMemo(() => ({ tema, oscuro, cambiarTema }), [tema, oscuro, cambiarTema]);

  return <ThemeContext value={valor}>{children}</ThemeContext>;
}
