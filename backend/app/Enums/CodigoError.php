<?php

namespace App\Enums;

/**
 * Códigos estables del contrato de error `{message, code, errors?}` (reglas/04).
 * El frontend los espejará en src/constants/api-errors.constants.ts (Fase 6).
 */
enum CodigoError: string
{
    case Validacion = 'VALIDACION';
    case NoAutenticado = 'NO_AUTENTICADO';
    case SinPermiso = 'SIN_PERMISO';
    case NoEncontrado = 'NO_ENCONTRADO';
    case MetodoNoPermitido = 'METODO_NO_PERMITIDO';
    case CsrfVencido = 'CSRF_VENCIDO';
    case DemasiadasSolicitudes = 'DEMASIADAS_SOLICITUDES';
    case Conflicto = 'CONFLICTO';
    case ErrorInterno = 'ERROR_INTERNO';
    case UsuarioInactivo = 'USUARIO_INACTIVO';
    case EmpresaSuspendida = 'EMPRESA_SUSPENDIDA';
    case SinEmpresa = 'SIN_EMPRESA';
    case OperacionNoPermitida = 'OPERACION_NO_PERMITIDA';
    case FueraDeHorario = 'FUERA_DE_HORARIO';
    case TransicionNoPermitida = 'TRANSICION_NO_PERMITIDA';
    case StockInsuficiente = 'STOCK_INSUFICIENTE';
    case ProductoNoDisponible = 'PRODUCTO_NO_DISPONIBLE';
    case ComprobanteEnProceso = 'COMPROBANTE_EN_PROCESO';
    case SinDisponibilidad = 'SIN_DISPONIBILIDAD';
}
