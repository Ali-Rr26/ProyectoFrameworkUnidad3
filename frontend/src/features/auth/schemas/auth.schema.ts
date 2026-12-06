import { z } from 'zod';

export const loginSchema = z.object({
  email: z.email('Ingrese un correo válido.'),
  password: z.string().min(1, 'Ingrese su contraseña.'),
  recordar: z.boolean(),
});

export type LoginForm = z.infer<typeof loginSchema>;

export const registroSchema = z
  .object({
    nombre: z.string().trim().min(2, 'Ingrese su nombre.').max(120),
    email: z.email('Ingrese un correo válido.'),
    telefono: z.string().trim().max(20).optional(),
    password: z
      .string()
      .min(8, 'Mínimo 8 caracteres.')
      .regex(/\p{L}/u, 'Debe incluir al menos una letra.'),
    password_confirmation: z.string(),
  })
  .refine((d) => d.password === d.password_confirmation, {
    path: ['password_confirmation'],
    message: 'Las contraseñas no coinciden.',
  });

export type RegistroForm = z.infer<typeof registroSchema>;
