<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('name', 'nombre');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nombre', 120)->change();
            $table->uuid()->unique()->after('id');
            $table->string('telefono', 20)->nullable()->after('email');
            $table->foreignId('role_id')->after('telefono')->constrained()->restrictOnDelete();
            $table->foreignId('empresa_id')->nullable()->after('role_id')->constrained()->restrictOnDelete();
            $table->boolean('is_active')->default(true)->after('empresa_id');

            $table->index(['empresa_id', 'role_id']);
        });

        // `OR REPLACE`: migrate:fresh borra tablas pero no funciones.
        // Un CHECK no puede consultar otra tabla: la regla «el personal tiene empresa;
        // Clientes y Superadmin no» (spec §1.8) se garantiza con un trigger.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION validar_empresa_de_usuario() RETURNS trigger AS $$
            DECLARE
                requiere boolean;
            BEGIN
                SELECT requiere_empresa INTO requiere FROM roles WHERE id = NEW.role_id;
                IF requiere AND NEW.empresa_id IS NULL THEN
                    RAISE EXCEPTION 'El personal debe pertenecer a una empresa.' USING ERRCODE = 'check_violation';
                ELSIF NOT requiere AND NEW.empresa_id IS NOT NULL THEN
                    RAISE EXCEPTION 'Clientes y Superadmin no pertenecen a una empresa.' USING ERRCODE = 'check_violation';
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER users_empresa_segun_rol
                BEFORE INSERT OR UPDATE OF role_id, empresa_id ON users
                FOR EACH ROW EXECUTE FUNCTION validar_empresa_de_usuario();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS users_empresa_segun_rol ON users; DROP FUNCTION IF EXISTS validar_empresa_de_usuario();');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['empresa_id', 'role_id']);
            $table->dropConstrainedForeignId('empresa_id');
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn(['uuid', 'telefono', 'is_active']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nombre', 255)->change();
            $table->renameColumn('nombre', 'name');
        });
    }
};
