<?php

namespace App\Enums;

/**
 * Catálogo de permisos (especificación §4.9.3). Las Gates se generan a partir de
 * estos casos; el código verifica permisos, nunca nombres de rol.
 */
enum Permiso: string
{
    case CatalogoVer = 'catalogo.ver';
    case CatalogoGestionar = 'catalogo.gestionar';
    case DisponibilidadGestionar = 'disponibilidad.gestionar';
    case PedidosCrear = 'pedidos.crear';
    case PedidosVerPropios = 'pedidos.ver_propios';
    case PedidosCancelarPropios = 'pedidos.cancelar_propios';
    case PedidosVerTodos = 'pedidos.ver_todos';
    case PedidosProcesar = 'pedidos.procesar';
    case PedidosCancelarConfirmados = 'pedidos.cancelar_confirmados';
    case PedidosAnular = 'pedidos.anular';
    case PedidosRepartir = 'pedidos.repartir';
    case PagosVerificar = 'pagos.verificar';
    case PagosReembolsar = 'pagos.reembolsar';
    case ReservasCrear = 'reservas.crear';
    case ReservasVerPropias = 'reservas.ver_propias';
    case ReservasCancelarPropias = 'reservas.cancelar_propias';
    case ReservasVerTodas = 'reservas.ver_todas';
    case ReservasGestionar = 'reservas.gestionar';
    case ReservasAprobar = 'reservas.aprobar';
    case UsuariosVer = 'usuarios.ver';
    case UsuariosGestionar = 'usuarios.gestionar';
    case RolesAsignar = 'roles.asignar';
    case ReportesOperativos = 'reportes.operativos';
    case ReportesCompletos = 'reportes.completos';
    case ConfiguracionGestionar = 'configuracion.gestionar';
    case AuditoriaOperaciones = 'auditoria.operaciones';
    case AuditoriaCompleta = 'auditoria.completa';
    case EmpresasGestionar = 'empresas.gestionar';
    case PlataformaReportes = 'plataforma.reportes';

    public function descripcion(): string
    {
        return match ($this) {
            self::CatalogoVer => 'Consultar catálogo, horario y disponibilidad',
            self::CatalogoGestionar => 'Crear y editar productos, categorías, precios y mesas',
            self::DisponibilidadGestionar => 'Marcar agotado, ajustar stock y bloquear mesas o franjas',
            self::PedidosCrear => 'Crear pedidos propios',
            self::PedidosVerPropios => 'Ver pedidos propios y su historial',
            self::PedidosCancelarPropios => 'Cancelar pedidos propios pendientes',
            self::PedidosVerTodos => 'Ver pedidos de todos los clientes',
            self::PedidosProcesar => 'Confirmar, preparar, marcar listo, entregar y cancelar pendientes',
            self::PedidosCancelarConfirmados => 'Cancelar pedidos confirmados o en preparación',
            self::PedidosAnular => 'Anular pedidos entregados',
            self::PedidosRepartir => 'Ver pedidos asignados, marcarlos en camino y entregados',
            self::PagosVerificar => 'Aprobar o rechazar transferencias y registrar efectivo',
            self::PagosReembolsar => 'Marcar pagos como reembolsados',
            self::ReservasCrear => 'Crear reservas propias',
            self::ReservasVerPropias => 'Ver reservas propias',
            self::ReservasCancelarPropias => 'Cancelar reservas propias con anticipación',
            self::ReservasVerTodas => 'Ver todas las reservas y la ocupación',
            self::ReservasGestionar => 'Check-in, completar, inasistencia y cancelar con motivo',
            self::ReservasAprobar => 'Aprobar o rechazar reservas de grupos grandes',
            self::UsuariosVer => 'Listar y consultar usuarios',
            self::UsuariosGestionar => 'Crear, editar, activar y desactivar usuarios',
            self::RolesAsignar => 'Cambiar el rol de un usuario',
            self::ReportesOperativos => 'Reportes del día o turno',
            self::ReportesCompletos => 'Reportes históricos y exportación CSV',
            self::ConfiguracionGestionar => 'Horarios, cierres, límites y parámetros',
            self::AuditoriaOperaciones => 'Auditoría de estados, cancelaciones y reembolsos',
            self::AuditoriaCompleta => 'Toda la auditoría de la empresa',
            self::EmpresasGestionar => 'Crear, editar y suspender empresas',
            self::PlataformaReportes => 'Reportes y auditoría globales',
        };
    }
}
