import { SystemStatus } from './features/health/SystemStatus';

export default function App() {
  return (
    <main className="mx-auto flex min-h-screen max-w-md flex-col justify-center gap-6 p-6">
      <header>
        <h1 className="text-2xl font-bold text-primary-deep">Plataforma Cafeterías</h1>
        <p className="text-slate-600">Fase 1 · Estado del sistema</p>
      </header>
      <SystemStatus />
    </main>
  );
}
