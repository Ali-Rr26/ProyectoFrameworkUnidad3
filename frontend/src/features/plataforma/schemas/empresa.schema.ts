import { z } from 'zod';

export const empresaSchema = z
  .object({
    nombre: z.string().trim().min(2, 'Ingrese el nombre.').max(120),
    slug: z
      .string()
      .trim()
      .regex(/^[a-z0-9]+(?:-[a-z0-9]+)*$/, 'Solo minúsculas, números y guiones.')
      .max(120),
    ruc: z.string().regex(/^\d{13}$/, '13 dígitos.'),
    email: z.email('Correo válido.'),
    telefono: z.string().max(20).optional(),
    direccion: z.string().max(255).optional(),
    administrador: z.object({
      nombre: z.string().trim().min(2, 'Nombre del administrador.').max(120),
      email: z.email('Correo válido.'),
      password: z.string().min(8, 'Mínimo 8 caracteres.'),
      password_confirmation: z.string(),
    }),
  })
  .refine((d) => d.administrador.password === d.administrador.password_confirmation, {
    path: ['administrador', 'password_confirmation'],
    message: 'Las contraseñas no coinciden.',
  });

export type EmpresaForm = z.infer<typeof empresaSchema>;
