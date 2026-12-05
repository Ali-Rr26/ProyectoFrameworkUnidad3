import type { ReactNode } from 'react';
import { cn } from '../../utils/cn';

const TONOS = {
  neutral: 'border-border-input text-text-muted',
  primary: 'border-primary text-text',
  success: 'border-success text-success',
  warning: 'border-warning text-warning',
  danger: 'border-danger text-danger',
  info: 'border-info text-info',
} as const;

export type TonoBadge = keyof typeof TONOS;

interface BadgeProps {
  tono?: TonoBadge;
  children: ReactNode;
  className?: string;
}

/** Estado con texto (nunca solo color). Texto de color solo sobre `surface` (contraste medido en reglas/07). */
export function Badge({ tono = 'neutral', children, className }: BadgeProps) {
  return (
    <span
      className={cn(
        'inline-flex items-center gap-1 rounded-full border bg-surface px-2.5 py-0.5 text-sm font-medium whitespace-nowrap',
        TONOS[tono],
        className,
      )}
    >
      {children}
    </span>
  );
}
