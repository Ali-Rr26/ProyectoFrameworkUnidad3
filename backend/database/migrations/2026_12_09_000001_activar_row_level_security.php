<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Row-Level Security (spec §1.8, caso práctico U3 T4): segunda capa de aislamiento bajo
 * EmpresaScope. Con `app.empresa_id` fijado (personal y rutas por slug), PostgreSQL solo
 * deja leer y escribir filas de esa empresa, aunque la consulta use withoutGlobalScopes()
 * o DB::table(). Sin empresa (Superadmin, cliente en sus pedidos, consola) no restringe:
 * ahí protegen las Policies por propietario.
 *
 * Las peticiones HTTP usan el rol `DB_RLS_ROLE` (sin superusuario ni BYPASSRLS) vía
 * SET ROLE; un superusuario ignora RLS. `users` queda fuera: el personal debe ver a los
 * clientes de sus pedidos (filtrado por la aplicación).
 */
return new class extends Migration
{
    private const TABLAS = [
        'audit_logs', 'bloqueos_mesa', 'categorias', 'cierres_especiales', 'configuraciones',
        'historial_estados', 'horarios_atencion', 'mesas', 'pagos', 'pedido_items', 'pedidos',
        'productos', 'zonas_envio',
    ];

    public function up(): void
    {
        DB::statement("CREATE OR REPLACE FUNCTION app_empresa_actual() RETURNS bigint LANGUAGE sql STABLE
            AS \$\$ SELECT NULLIF(current_setting('app.empresa_id', true), '')::bigint \$\$");

        foreach (self::TABLAS as $tabla) {
            DB::statement("ALTER TABLE {$tabla} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$tabla} FORCE ROW LEVEL SECURITY");
            // (SELECT …) se evalúa una vez por consulta: el índice por empresa_id sigue sirviendo.
            DB::statement("CREATE POLICY {$tabla}_por_empresa ON {$tabla}
                USING ((SELECT app_empresa_actual()) IS NULL OR empresa_id = (SELECT app_empresa_actual()))
                WITH CHECK ((SELECT app_empresa_actual()) IS NULL OR empresa_id = (SELECT app_empresa_actual()))");
        }

        $this->crearRolDeAplicacion();
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla) {
            DB::statement("DROP POLICY IF EXISTS {$tabla}_por_empresa ON {$tabla}");
            DB::statement("ALTER TABLE {$tabla} NO FORCE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$tabla} DISABLE ROW LEVEL SECURITY");
        }

        DB::statement('DROP FUNCTION IF EXISTS app_empresa_actual()');
        // El rol se conserva: es de todo el clúster y puede usarlo otra base (p. ej. la de pruebas).
    }

    /**
     * Rol sin privilegios especiales al que la aplicación cambia en cada petición. Si el
     * usuario de migraciones no puede crear roles (producción), lo crea el DBA con estos
     * mismos permisos.
     */
    private function crearRolDeAplicacion(): void
    {
        $rol = config('database.connections.pgsql.rls_role');
        $puede = DB::selectOne('SELECT rolsuper OR rolcreaterole AS puede FROM pg_roles WHERE rolname = current_user');

        if (! is_string($rol) || preg_match('/^[a-z_][a-z0-9_]*$/', $rol) !== 1 || ! ($puede->puede ?? false)) {
            return;
        }

        DB::statement("DO \$\$ BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = '{$rol}') THEN
                CREATE ROLE {$rol} NOLOGIN NOSUPERUSER NOBYPASSRLS NOCREATEDB NOCREATEROLE;
            END IF;
        END \$\$");
        DB::statement("GRANT {$rol} TO CURRENT_USER");
        DB::statement("GRANT USAGE ON SCHEMA public TO {$rol}");
        DB::statement("GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO {$rol}");
        DB::statement("GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO {$rol}");
        DB::statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO {$rol}");
        DB::statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO {$rol}");
    }
};
