import type { ComponentProps } from 'react';
import { cn } from '../../utils/cn';
import { Spinner } from './Spinner';

const VARIANTES = {
  primary: 'bg-primary text-primary-fg hover:bg-primary-hover hover:text-primary-hover-fg',
  secondary: 'border border-border-input bg-surface text-text hover:bg-surface-alt',
  ghost: 'text-text hover:bg-surface-alt',
  danger: 'border border-danger bg-surface text-danger hover:bg-surface-alt',
} as const;

const TAMANOS = {
  sm: 'min-h-11 px-3 text-sm',
  md: 'min-h-11 px-4 text-base',
} as const;

export interface ButtonProps extends ComponentProps<'button'> {
  variant?: keyof typeof VARIANTES;
  size?: keyof typeof TAMANOS;
  cargando?: boolean;
}

export function Button({
  variant = 'primary',
  size = 'md',
  cargando = false,
  disabled,
  className,
  children,
  type = 'button',
  ...props
}: ButtonProps) {
  return (
    <button
      type={type}
      disabled={disabled || cargando}
      aria-busy={cargando || undefined}
      className={cn(
        'inline-flex min-w-11 items-center justify-center gap-2 rounded-md font-medium transition-colors',
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background',
        'disabled:cursor-not-allowed disabled:opacity-60',
        VARIANTES[variant],
        TAMANOS[size],
        className,
      )}
      {...props}
    >
      {cargando && <Spinner className="text-current" />}
      {children}
    </button>
  );
}
