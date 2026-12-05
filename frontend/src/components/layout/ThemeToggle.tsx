import { TEMAS, TEMA_ETIQUETAS } from '../../constants/theme.constants';
import { useTheme } from '../../hooks/useTheme';
import { Button } from '../ui';

const ICONOS = { claro: '☀', oscuro: '☾', sistema: '◐' } as const;

/** Alterna claro → oscuro → sistema; el estado actual se ve en el ícono y en la etiqueta. */
export function ThemeToggle() {
  const { tema, cambiarTema } = useTheme();
  const siguiente = TEMAS[(TEMAS.indexOf(tema) + 1) % TEMAS.length];

  return (
    <Button
      variant="ghost"
      size="sm"
      onClick={() => cambiarTema(siguiente)}
      aria-label={`${TEMA_ETIQUETAS[tema]}. Cambiar a ${TEMA_ETIQUETAS[siguiente].toLowerCase()}`}
      title={TEMA_ETIQUETAS[tema]}
    >
      <span aria-hidden="true" className="text-lg">
        {ICONOS[tema]}
      </span>
    </Button>
  );
}
