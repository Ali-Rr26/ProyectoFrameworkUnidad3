import { z } from 'zod';

export const checkoutSchema = z
  .object({
    tipo_entrega: z.enum(['retiro', 'domicilio']),
    zona: z.string().optional(),
    direccion: z.string().optional(),
    metodo_pago: z.enum(['tarjeta', 'transferencia', 'efectivo']),
    notas: z.string().max(500).optional(),
  })
  .refine((d) => d.tipo_entrega === 'retiro' || Boolean(d.zona), {
    path: ['zona'],
    message: 'Elija la zona de entrega.',
  })
  .refine((d) => d.tipo_entrega === 'retiro' || Boolean(d.direccion), {
    path: ['direccion'],
    message: 'Elija una dirección.',
  });

export type CheckoutForm = z.infer<typeof checkoutSchema>;

/** Solo se envía a la API; nunca se guarda (spec: solo los últimos 4 dígitos en el backend). */
export const tarjetaSchema = z.object({
  numero: z.string().regex(/^\d{13,19}$/, 'Entre 13 y 19 dígitos, sin espacios.'),
  vencimiento: z.string().regex(/^(0[1-9]|1[0-2])\/\d{2}$/, 'Formato MM/AA.'),
  cvv: z.string().regex(/^\d{3,4}$/, '3 o 4 dígitos.'),
  titular: z.string().trim().min(3, 'Nombre como aparece en la tarjeta.').max(120),
});

export type TarjetaForm = z.infer<typeof tarjetaSchema>;

export const direccionSchema = z.object({
  alias: z.string().trim().min(2, 'Ej.: Casa, Oficina.').max(50),
  calle: z.string().trim().min(5, 'Ingrese la dirección completa.').max(200),
  referencia: z.string().max(200).optional(),
  telefono: z.string().trim().min(7, 'Teléfono de contacto.').max(20),
});

export type DireccionForm = z.infer<typeof direccionSchema>;
