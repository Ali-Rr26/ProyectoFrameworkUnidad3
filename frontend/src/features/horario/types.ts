export interface DiaHorario {
  dia_semana: number;
  apertura: string;
  cierre: string;
  activo: boolean;
}

export interface CierreEspecial {
  uuid: string;
  fecha: string;
  motivo: string;
}

/** Parámetros de operación de la empresa (`/api/app/configuracion`). */
export interface Configuracion {
  corte_pedidos_minutos: number;
  limite_personas_grupo: number;
  duracion_reserva_minutos: number;
  cancelacion_reserva_horas: number;
  minutos_sin_pago: number;
  entrega_domicilio: boolean;
  pedido_minimo_domicilio: string;
  envio_gratis_desde: string | null;
}
