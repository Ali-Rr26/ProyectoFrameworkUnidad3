import { PageHeader } from '../../components/layout/PageHeader';
import { TablaPagos } from '../../features/pagos/components/TablaPagos';

/** Verificación de transferencias (Operador y superiores). */
export default function PagosPage() {
  return (
    <>
      <PageHeader titulo="Pagos por verificar" />
      <TablaPagos estado="en_revision" />
    </>
  );
}
