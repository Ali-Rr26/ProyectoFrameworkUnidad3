import type { FieldErrors, Path, UseFormReturn } from 'react-hook-form';
import { Input, Select } from '../../../components/ui';
import type { OpcionSelect } from '../../../components/ui';
import type { UsuarioForm } from '../schemas/usuario.schema';

interface UsuarioCamposProps<T extends UsuarioForm> {
  form: UseFormReturn<T>;
  roles: OpcionSelect[];
}

/** Campos comunes del alta de usuario (Personal de la empresa y Usuarios de plataforma). */
export function UsuarioCampos<T extends UsuarioForm>({ form, roles }: UsuarioCamposProps<T>) {
  const errores = form.formState.errors as FieldErrors<UsuarioForm>;
  const campo = (nombre: keyof UsuarioForm) => ({
    error: errores[nombre]?.message,
    ...form.register(nombre as Path<T>),
  });

  return (
    <>
      <Input label="Nombre" autoComplete="off" {...campo('nombre')} />
      <Input label="Correo" type="email" autoComplete="off" {...campo('email')} />
      <div className="grid gap-4 md:grid-cols-2">
        <Input label="Teléfono (opcional)" type="tel" {...campo('telefono')} />
        <Select label="Rol" placeholder="Elija un rol" opciones={roles} {...campo('rol')} />
        <Input
          label="Contraseña"
          type="password"
          autoComplete="new-password"
          {...campo('password')}
        />
        <Input
          label="Confirmar contraseña"
          type="password"
          autoComplete="new-password"
          {...campo('password_confirmation')}
        />
      </div>
    </>
  );
}
