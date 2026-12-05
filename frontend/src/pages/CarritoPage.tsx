import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm, useWatch } from 'react-hook-form';
import { Link, useNavigate } from 'react-router';
import { PageHeader } from '../components/layout/PageHeader';
import { Button, EmptyState, FormError, Select, Textarea } from '../components/ui';
import { MESSAGES } from '../constants/messages.constants';
import { QUERY_KEYS } from '../constants/query-keys.constants';
import { ROUTES } from '../constants/routes.constants';
import { useDirecciones, useOpcionesEntrega } from '../features/catalogo/hooks/useCatalogo';
import { NuevaDireccion } from '../features/pedidos/components/NuevaDireccion';
import { checkoutSchema } from '../features/pedidos/schemas/pedido.schema';
import type { CheckoutForm } from '../features/pedidos/schemas/pedido.schema';
import { useAuth } from '../hooks/useAuth';
import { useCarrito } from '../hooks/useCarrito';
import { useMutacion } from '../hooks/useMutacion';
import { crearPedido } from '../services/pedidos.service';
import { formatearMoneda } from '../utils/formato';
import { aplicarErrores } from '../utils/formularios';

const METODOS = [
  { valor: 'tarjeta', etiqueta: 'Tarjeta' },
  { valor: 'transferencia', etiqueta: 'Transferencia (subir comprobante)' },
  { valor: 'efectivo', etiqueta: 'Efectivo al retirar o recibir' },
];

/** Carrito y checkout: el backend valida horario, stock y recalcula el total. */
export default function CarritoPage() {
  const { usuario } = useAuth();
  const { carrito, subtotal, cambiarCantidad, vaciar } = useCarrito();
  const navegar = useNavigate();
  const slug = carrito.empresa?.slug;
  const entrega = useOpcionesEntrega(slug);
  const direcciones = useDirecciones(Boolean(usuario));
  // Misma clave en los reintentos de este checkout: el backend no duplica el pedido.
  const [clave] = useState(() => crypto.randomUUID());
  const [errorGeneral, setErrorGeneral] = useState<string | null>(null);
  const {
    register,
    handleSubmit,
    control,
    setError,
    setValue,
    formState: { errors, isValid },
  } = useForm<CheckoutForm>({
    resolver: zodResolver(checkoutSchema),
    mode: 'onChange',
    defaultValues: { tipo_entrega: 'retiro', metodo_pago: 'tarjeta' },
  });
  const domicilio = useWatch({ control, name: 'tipo_entrega' }) === 'domicilio';
  const zonaElegida = useWatch({ control, name: 'zona' });
  const zona = entrega.data?.zonas.find((z) => z.uuid === zonaElegida);

  const crear = useMutacion(
    (datos: CheckoutForm) => crearPedido(slug ?? '', { ...datos, items: carrito.items }, clave),
    {
      invalidar: [QUERY_KEYS.misPedidos],
      exito: (p) => `Pedido ${p.codigo} creado.`,
      alTerminar: (p) => {
        vaciar();
        navegar(ROUTES.miPedido(p.uuid));
      },
    },
  );

  if (!carrito.empresa || carrito.items.length === 0) {
    return (
      <EmptyState
        titulo={MESSAGES.carritoVacio}
        accion={
          <Link to={ROUTES.inicio} className="text-link underline">
            Ver cafeterías
          </Link>
        }
      />
    );
  }

  const enviar = handleSubmit((datos) =>
    crear.mutate(
      {
        ...datos,
        zona: domicilio ? datos.zona : undefined,
        direccion: domicilio ? datos.direccion : undefined,
        notas: datos.notas || undefined,
      },
      { onError: (error) => setErrorGeneral(aplicarErrores(error, setError)) },
    ),
  );

  return (
    <>
      <PageHeader titulo="Carrito" descripcion={carrito.empresa.nombre} />
      <div className="grid gap-6 lg:grid-cols-2">
        <ul className="flex flex-col gap-3">
          {carrito.items.map((i) => (
            <li
              key={i.producto}
              className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-surface p-3"
            >
              <div className="min-w-0">
                <p className="truncate font-medium" title={i.nombre}>
                  {i.nombre}
                </p>
                <p className="text-sm text-text-muted">{formatearMoneda(i.precio)}</p>
              </div>
              <div className="flex items-center gap-2">
                <Button
                  variant="secondary"
                  size="sm"
                  aria-label={`Quitar uno de ${i.nombre}`}
                  onClick={() => cambiarCantidad(i.producto, i.cantidad - 1)}
                >
                  −
                </Button>
                <span className="w-8 text-center tabular-nums" aria-label="Cantidad">
                  {i.cantidad}
                </span>
                <Button
                  variant="secondary"
                  size="sm"
                  aria-label={`Agregar uno de ${i.nombre}`}
                  onClick={() => cambiarCantidad(i.producto, i.cantidad + 1)}
                >
                  +
                </Button>
              </div>
            </li>
          ))}
          <li className="flex justify-between px-1 font-semibold">
            <span>Subtotal referencial</span>
            <span className="tabular-nums">{formatearMoneda(subtotal)}</span>
          </li>
          {zona && (
            <li className="flex justify-between px-1 text-sm text-text-muted">
              <span>Envío ({zona.nombre})</span>
              <span className="tabular-nums">{formatearMoneda(zona.costo)}</span>
            </li>
          )}
        </ul>

        {usuario ? (
          <form
            onSubmit={enviar}
            noValidate
            className="flex flex-col gap-4 rounded-lg border border-border bg-surface p-4"
          >
            <FormError mensaje={errorGeneral} />
            <Select
              label="Entrega"
              opciones={[
                { valor: 'retiro', etiqueta: 'Retiro en la cafetería' },
                ...(entrega.data?.domicilio
                  ? [{ valor: 'domicilio', etiqueta: 'A domicilio' }]
                  : []),
              ]}
              {...register('tipo_entrega')}
            />
            {domicilio && entrega.data && (
              <>
                <Select
                  label="Zona"
                  placeholder="Elija una zona"
                  opciones={entrega.data.zonas.map((z) => ({
                    valor: z.uuid,
                    etiqueta: `${z.nombre} · ${formatearMoneda(z.costo)}`,
                  }))}
                  error={errors.zona?.message}
                  ayuda={
                    entrega.data.pedido_minimo_domicilio
                      ? `Pedido mínimo ${formatearMoneda(entrega.data.pedido_minimo_domicilio)}`
                      : undefined
                  }
                  {...register('zona')}
                />
                <Select
                  label="Dirección"
                  placeholder="Elija una dirección"
                  opciones={(direcciones.data ?? []).map((d) => ({
                    valor: d.uuid,
                    etiqueta: `${d.alias} · ${d.calle}`,
                  }))}
                  error={errors.direccion?.message}
                  {...register('direccion')}
                />
                <NuevaDireccion
                  onCreada={(d) => setValue('direccion', d.uuid, { shouldValidate: true })}
                />
              </>
            )}
            <Select label="Método de pago" opciones={METODOS} {...register('metodo_pago')} />
            <Textarea
              label="Notas (opcional)"
              maxLength={500}
              error={errors.notas?.message}
              {...register('notas')}
            />
            <Button type="submit" disabled={!isValid} cargando={crear.isPending}>
              Confirmar pedido
            </Button>
          </form>
        ) : (
          <EmptyState
            titulo="Inicie sesión para confirmar su pedido."
            accion={
              <Link
                to={ROUTES.login}
                state={{ desde: ROUTES.carrito }}
                className="text-link underline"
              >
                {MESSAGES.ingresar}
              </Link>
            }
          />
        )}
      </div>
    </>
  );
}
