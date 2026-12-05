import { PageHeader } from '../../components/layout/PageHeader';
import { TablaAuditoria } from '../../features/reportes/components/TablaAuditoria';

export default function AuditoriaGlobalPage() {
  return (
    <>
      <PageHeader titulo="Auditoría global" />
      <TablaAuditoria url="/plataforma/auditoria" conEmpresa />
    </>
  );
}
