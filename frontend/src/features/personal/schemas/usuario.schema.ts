import { z } from 'zod';

const campos = {
  nombre: z.string().trim().min(2, 'Ingrese el nombre.').max(120),
  email: z.email('Ingrese un correo válido.'),
  telefono: z.string().max(20).optional(),
  rol: z.string().min(1, 'Elija un rol.'),
  password: z.string().min(8, 'Mínimo 8 caracteres.'),
  password_confirmation: z.string(),
};

const coinciden = (d: { password: string; password_confirmation: string }) =>
  d.password === d.password_confirmation;
const noCoinciden = { path: ['password_confirmation'], message: 'Las contraseñas no coinciden.' };

export const usuarioSchema = z.object(campos).refine(coinciden, noCoinciden);

/** Superadmin: mismo formulario más la empresa destino. */
export const usuarioPlataformaSchema = z
  .object({ ...campos, empresa: z.string().min(1, 'Elija una empresa.') })
  .refine(coinciden, noCoinciden);

export type UsuarioForm = z.infer<typeof usuarioSchema>;
export type UsuarioPlataformaForm = z.infer<typeof usuarioPlataformaSchema>;

export const USUARIO_VACIO: UsuarioForm = {
  nombre: '',
  email: '',
  telefono: '',
  rol: '',
  password: '',
  password_confirmation: '',
};
