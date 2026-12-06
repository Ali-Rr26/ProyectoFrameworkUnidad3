import { zodResolver } from '@hookform/resolvers/zod';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { Button, FormError, Input } from '../../../components/ui';
import { QUERY_KEYS } from '../../../constants/query-keys.constants';
import { useMutacion } from '../../../hooks/useMutacion';
import { pagarConTarjeta } from '../../../services/pedidos.service';
import { aplicarErrores } from '../../../utils/formularios';
import { tarjetaSchema } from '../schemas/pedido.schema';
import type { TarjetaForm } from '../schemas/pedido.schema';

/** Pasarela simulada: los datos van directo a la API y no se guardan en el navegador. */
export function PagoTarjeta({ pedido }: { pedido: string }) {
  const [errorGeneral, setErrorGeneral] = useState<string | null>(null);
  const {
    register,
    handleSubmit,
    setError,
    reset,
    formState: { errors, isValid },
  } = useForm<TarjetaForm>({ resolver: zodResolver(tarjetaSchema), mode: 'onChange' });
  const pagar = useMutacion((datos: TarjetaForm) => pagarConTarjeta(pedido, datos), {
    invalidar: [QUERY_KEYS.miPedido(pedido), QUERY_KEYS.misPedidos],
    exito: 'Pago procesado.',
  });

  const enviar = handleSubmit((datos) =>
    pagar.mutate(datos, {
      onSettled: () => reset({ ...datos, numero: '', cvv: '' }),
      onError: (error) => setErrorGeneral(aplicarErrores(error, setError)),
    }),
  );

  return (
    <form onSubmit={enviar} noValidate autoComplete="off" className="flex flex-col gap-4">
      <FormError mensaje={errorGeneral} />
      <Input
        label="Número de tarjeta"
        inputMode="numeric"
        autoComplete="cc-number"
        error={errors.numero?.message}
        {...register('numero')}
      />
      <div className="grid gap-4 md:grid-cols-2">
        <Input
          label="Vencimiento (MM/AA)"
          placeholder="12/28"
          autoComplete="cc-exp"
          error={errors.vencimiento?.message}
          {...register('vencimiento')}
        />
        <Input
          label="CVV"
          inputMode="numeric"
          type="password"
          autoComplete="cc-csc"
          error={errors.cvv?.message}
          {...register('cvv')}
        />
      </div>
      <Input
        label="Titular"
        autoComplete="cc-name"
        error={errors.titular?.message}
        {...register('titular')}
      />
      <Button type="submit" disabled={!isValid} cargando={pagar.isPending}>
        Pagar
      </Button>
    </form>
  );
}
