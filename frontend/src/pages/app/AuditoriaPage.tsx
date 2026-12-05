import { PageHeader } from '../../components/layout/PageHeader';
import { TablaAuditoria } from '../../features/reportes/components/TablaAuditoria';

/** Supervisor: solo operaciones; Administrador: toda la de su empresa (lo decide el backend). */
export default function AuditoriaPage() {
  return (
    <>
      <PageHeader titulo="Auditoría" />
      <TablaAuditoria url="/app/auditoria" />
    </>
  );
}
