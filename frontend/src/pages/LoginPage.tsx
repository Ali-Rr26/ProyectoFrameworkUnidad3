import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { Link, Navigate, useLocation, useNavigate } from 'react-router';
import { AuthCard } from '../components/layout/AuthCard';
import { Button, FormError, Input } from '../components/ui';
import { MESSAGES } from '../constants/messages.constants';
import { MENU_PERSONAL } from '../constants/navigation.constants';
import { ROUTES } from '../constants/routes.constants';
import { loginSchema } from '../features/auth/schemas/auth.schema';
import type { LoginForm } from '../features/auth/schemas/auth.schema';
import { useAuth } from '../hooks/useAuth';
import { aplicarErrores } from '../utils/formularios';
import { inicioPara } from '../utils/menu';

export default function LoginPage() {
  const { usuario, ingresar } = useAuth();
  const navegar = useNavigate();
  const desde = (useLocation().state as { desde?: string } | null)?.desde;
  const [errorGeneral, setErrorGeneral] = useState<string | null>(null);
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting, isValid },
  } = useForm<LoginForm>({
    resolver: zodResolver(loginSchema),
    mode: 'onChange',
    defaultValues: { recordar: false },
  });

  if (usuario) return <Navigate to={inicioPara(usuario, MENU_PERSONAL)} replace />;

  const enviar = handleSubmit(async (datos) => {
    setErrorGeneral(null);
    try {
      const perfil = await ingresar(datos);
      navegar(desde ?? inicioPara(perfil, MENU_PERSONAL), { replace: true });
    } catch (error) {
      setErrorGeneral(aplicarErrores(error, setError));
    }
  });

  return (
    <AuthCard
      titulo={MESSAGES.ingresar}
      subtitulo="Ingrese a su cuenta para continuar."
      pie={
        <>
          ¿No tiene cuenta?{' '}
          <Link to={ROUTES.registro} className="font-semibold text-link underline">
            {MESSAGES.registrarse}
          </Link>
        </>
      }
    >
      <form onSubmit={enviar} noValidate className="flex flex-col gap-4">
        <FormError mensaje={errorGeneral} />
        <Input
          label="Correo"
          type="email"
          autoComplete="email"
          error={errors.email?.message}
          {...register('email')}
        />
        <Input
          label="Contraseña"
          type="password"
          autoComplete="current-password"
          error={errors.password?.message}
          {...register('password')}
        />
        <label className="flex min-h-11 items-center gap-2 text-sm">
          <input type="checkbox" className="size-5 accent-primary" {...register('recordar')} />
          Mantener la sesión iniciada
        </label>
        <Button type="submit" className="w-full" disabled={!isValid} cargando={isSubmitting}>
          {MESSAGES.ingresar}
        </Button>
      </form>
    </AuthCard>
  );
}
