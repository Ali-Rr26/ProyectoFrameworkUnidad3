<?php

use App\Enums\EstadoReserva;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reservas de mesa (spec §1.3 «Reserva», §1.7). La restricción EXCLUDE en `reserva_mesa`
 * impide en la base que dos reservas activas ocupen la misma mesa en franjas solapadas,
 * aunque lleguen a la vez. Incluye las políticas RLS de las tablas nuevas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservas', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('empresa_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('codigo', 20);
            $table->string('estado', 20)->default(EstadoReserva::Pendiente->value);
            $table->unsignedSmallInteger('personas');
            $table->timestampTz('inicio');
            $table->timestampTz('fin');
            $table->string('notas', 500)->nullable();
            $table->uuid('idempotency_key');
            $table->timestampsTz();

            $table->unique(['empresa_id', 'codigo']);
            $table->unique(['empresa_id', 'id']);
            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['empresa_id', 'estado', 'inicio']);
            $table->index(['user_id', 'inicio']);
        });

        Schema::create('reserva_mesa', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('reserva_id');
            $table->unsignedBigInteger('mesa_id');
            // false al completar, cancelar o no asistir: libera la mesa y conserva el historial.
            $table->boolean('activa')->default(true);
            $table->timestampsTz();

            $table->unique(['reserva_id', 'mesa_id']);
            $table->index('empresa_id');
        });

        $estados = "'".implode("','", EstadoReserva::valores())."'";

        DB::statement("ALTER TABLE reservas ADD CONSTRAINT reservas_estado_valido CHECK (estado IN ({$estados}))");
        DB::statement('ALTER TABLE reservas ADD CONSTRAINT reservas_fin_posterior CHECK (fin > inicio)');
        DB::statement('ALTER TABLE reservas ADD CONSTRAINT reservas_personas_positivas CHECK (personas > 0)');
        DB::statement('ALTER TABLE reserva_mesa ADD COLUMN periodo tstzrange NOT NULL');
        DB::statement('ALTER TABLE reserva_mesa ADD CONSTRAINT reserva_mesa_reserva_misma_empresa
            FOREIGN KEY (empresa_id, reserva_id) REFERENCES reservas (empresa_id, id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE reserva_mesa ADD CONSTRAINT reserva_mesa_mesa_misma_empresa
            FOREIGN KEY (empresa_id, mesa_id) REFERENCES mesas (empresa_id, id) ON DELETE RESTRICT');
        // btree_gist (Fase 1) permite combinar igualdad de mesa con solapamiento de rango.
        DB::statement('ALTER TABLE reserva_mesa ADD CONSTRAINT reserva_mesa_sin_solapamiento
            EXCLUDE USING gist (mesa_id WITH =, periodo WITH &&) WHERE (activa)');

        foreach (['reservas', 'reserva_mesa'] as $tabla) {
            DB::statement("ALTER TABLE {$tabla} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$tabla} FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY {$tabla}_por_empresa ON {$tabla}
                USING ((SELECT app_empresa_actual()) IS NULL OR empresa_id = (SELECT app_empresa_actual()))
                WITH CHECK ((SELECT app_empresa_actual()) IS NULL OR empresa_id = (SELECT app_empresa_actual()))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reserva_mesa');
        Schema::dropIfExists('reservas');
    }
};
