import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ThemeToggle } from '../components/layout/ThemeToggle';
import { TEMA_STORAGE_KEY } from '../constants/theme.constants';
import { ThemeProvider } from './ThemeProvider';

describe('ThemeProvider', () => {
  beforeEach(() => {
    localStorage.clear();
    document.documentElement.classList.remove('dark');
    vi.stubGlobal('matchMedia', () => ({
      matches: false,
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
    }));
  });

  it('alterna claro → oscuro, aplica la clase dark y persiste la preferencia', async () => {
    localStorage.setItem(TEMA_STORAGE_KEY, 'claro');
    render(
      <ThemeProvider>
        <ThemeToggle />
      </ThemeProvider>,
    );
    expect(document.documentElement).not.toHaveClass('dark');

    await userEvent.click(screen.getByRole('button', { name: /tema claro/i }));

    expect(document.documentElement).toHaveClass('dark');
    expect(localStorage.getItem(TEMA_STORAGE_KEY)).toBe('oscuro');
  });
});
