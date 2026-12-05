import { PageHeader } from '../components/layout/PageHeader';
import { MESSAGES } from '../constants/messages.constants';
import { SystemStatus } from '../features/health/SystemStatus';

export default function EstadoPage() {
  return (
    <div className="max-w-md">
      <PageHeader titulo={MESSAGES.estadoSistema} />
      <SystemStatus />
    </div>
  );
}
