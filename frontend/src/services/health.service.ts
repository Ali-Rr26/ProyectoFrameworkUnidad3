import { api } from './api';

export interface HealthStatus {
  status: 'ok' | 'degraded';
  database: 'ok' | 'unavailable';
  time: string;
}

export async function getHealth(): Promise<HealthStatus> {
  const { data } = await api.get<HealthStatus>('/health');
  return data;
}
