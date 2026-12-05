<?php

namespace App\Enums;

/**
 * Roles del sistema y su matriz de permisos (especificación §4.9.1 y §4.9.4).
 * Es la fuente de los seeders; en tiempo de ejecución se consultan las tablas.
 * El Visitante no es un rol: es la ausencia de sesión.
 */
enum Rol: string
{
    case Cliente = 'cliente';
    case Repartidor = 'repartidor';
    case Operador = 'operador';
    case Supervisor = 'supervisor';
    case Administrador = 'administrador';
    case Superadmin = 'superadmin';

    public function nombre(): string
    {
        return match ($this) {
            self::Cliente => 'Cliente',
            self::Repartidor => 'Repartidor',
            self::Operador => 'Operador',
            self::Supervisor => 'Supervisor',
            self::Administrador => 'Administrador',
            self::Superadmin => 'Superadmin',
        };
    }

    /** Jerarquía para impedir la escalada de privilegios (§4.9.5). */
    public function nivel(): int
    {
        return match ($this) {
            self::Cliente => 10,
            self::Repartidor => 15,
            self::Operador => 20,
            self::Supervisor => 30,
            self::Administrador => 40,
            self::Superadmin => 50,
        };
    }

    /** El personal pertenece a una empresa; Clientes y Superadmin, no (§1.8). */
    public function requiereEmpresa(): bool
    {
        return in_array($this, [self::Repartidor, self::Operador, self::Supervisor, self::Administrador], true);
    }

    /** @return list<Permiso> */
    public function permisos(): array
    {
        $operador = [
            Permiso::CatalogoVer, Permiso::PedidosVerTodos, Permiso::PedidosProcesar,
            Permiso::PagosVerificar, Permiso::ReservasVerTodas, Permiso::ReservasGestionar,
            Permiso::UsuariosVer,
        ];
        $supervisor = [
            ...$operador,
            Permiso::DisponibilidadGestionar, Permiso::PedidosCancelarConfirmados,
            Permiso::PedidosAnular, Permiso::PagosReembolsar, Permiso::ReservasAprobar,
            Permiso::ReportesOperativos, Permiso::AuditoriaOperaciones,
        ];

        return match ($this) {
            self::Cliente => [
                Permiso::CatalogoVer, Permiso::PedidosCrear, Permiso::PedidosVerPropios,
                Permiso::PedidosCancelarPropios, Permiso::ReservasCrear,
                Permiso::ReservasVerPropias, Permiso::ReservasCancelarPropias,
            ],
            // Solo los pedidos a domicilio que le asignan (PedidoPolicy).
            self::Repartidor => [Permiso::PedidosRepartir],
            self::Operador => $operador,
            self::Supervisor => $supervisor,
            self::Administrador => [
                ...$supervisor,
                Permiso::CatalogoGestionar, Permiso::UsuariosGestionar, Permiso::RolesAsignar,
                Permiso::ReportesCompletos, Permiso::ConfiguracionGestionar,
                Permiso::AuditoriaCompleta,
            ],
            // Gate::before ya le concede todo; se guardan sus permisos para que
            // GET /api/auth/me los liste igual que para el resto.
            self::Superadmin => array_values(array_filter(
                Permiso::cases(),
                fn (Permiso $p): bool => ! in_array($p, self::Cliente->permisos(), true)
                    || $p === Permiso::CatalogoVer,
            )),
        };
    }
}
