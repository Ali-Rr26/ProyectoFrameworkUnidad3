import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { Link, useNavigate } from 'react-router';
import { AuthCard } from '../components/layout/AuthCard';
import { Button, FormError, Input } from '../components/ui';
import { MESSAGES } from '../constants/messages.constants';
import { ROUTES } from '../constants/routes.constants';
import { registroSchema } from '../features/auth/schemas/auth.schema';
import type { RegistroForm } from '../features/auth/schemas/auth.schema';
import { useAuth } from '../hooks/useAuth';
import { useToast } from '../hooks/useToast';
import { registrarse } from '../services/auth.service';
import { aplicarErrores } from '../utils/formularios';

export default function RegistroPage() {
  const { ingresar } = useAuth();
  const { mostrar } = useToast();
  const navegar = useNavigate();
  const [errorGeneral, setErrorGeneral] = useState<string | null>(null);
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting, isValid },
  } = useForm<RegistroForm>({ resolver: zodResolver(registroSchema), mode: 'onChange' });

  const enviar = handleSubmit(async (datos) => {
    setErrorGeneral(null);
    try {
      await registrarse({ ...datos, telefono: datos.telefono || undefined });
      await ingresar({ email: datos.email, password: datos.password });
      mostrar('Cuenta creada. ¡Bienvenido!', 'success');
      navegar(ROUTES.inicio, { replace: true });
    } catch (error) {
      setErrorGeneral(aplicarErrores(error, setError));
    }
  });

  return (
    <AuthCard
      titulo={MESSAGES.registrarse}
      subtitulo="Regístrese para pedir y reservar en las cafeterías."
      className="md:max-w-lg"
      pie={
        <>
          ¿Ya tiene cuenta?{' '}
          <Link to={ROUTES.login} className="font-semibold text-link underline">
            {MESSAGES.ingresar}
          </Link>
        </>
      }
    >
      <form onSubmit={enviar} noValidate className="flex flex-col gap-4">
        <FormError mensaje={errorGeneral} />
        <Input
          label="Nombre"
          autoComplete="name"
          error={errors.nombre?.message}
          {...register('nombre')}
        />
        <Input
          label="Correo"
          type="email"
          autoComplete="email"
          error={errors.email?.message}
          {...register('email')}
        />
        <Input
          label="Teléfono (opcional)"
          type="tel"
          autoComplete="tel"
          error={errors.telefono?.message}
          {...register('telefono')}
        />
        <div className="grid gap-4 md:grid-cols-2">
          <Input
            label="Contraseña"
            type="password"
            autoComplete="new-password"
            error={errors.password?.message}
            {...register('password')}
          />
          <Input
            label="Confirmar contraseña"
            type="password"
            autoComplete="new-password"
            error={errors.password_confirmation?.message}
            {...register('password_confirmation')}
          />
        </div>
        <Button type="submit" className="w-full" disabled={!isValid} cargando={isSubmitting}>
          {MESSAGES.registrarse}
        </Button>
      </form>
    </AuthCard>
  );
}
