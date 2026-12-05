import { z } from 'zod';

export const usuarioSchema = z
  .object({
    nombre: z.string().trim().min(2, 'Ingrese el nombre.').max(120),
    email: z.email('Ingrese un correo válido.'),
    telefono: z.string().max(20).optional(),
    rol: z.string().min(1, 'Elija un rol.'),
    password: z.string().min(8, 'Mínimo 8 caracteres.'),
    password_confirmation: z.string(),
  })
  .refine((d) => d.password === d.password_confirmation, {
    path: ['password_confirmation'],
    message: 'Las contraseñas no coinciden.',
  });

export type UsuarioForm = z.infer<typeof usuarioSchema>;
