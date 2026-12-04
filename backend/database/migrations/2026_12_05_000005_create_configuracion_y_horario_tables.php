<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Una fila por empresa con los parámetros de negocio (spec §1.8 «Configuración por empresa»).
        Schema::create('configuraciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('corte_pedidos_minutos')->default(30);
            $table->unsignedSmallInteger('limite_personas_grupo')->default(6);
            $table->unsignedSmallInteger('duracion_reserva_minutos')->default(90);
            $table->unsignedSmallInteger('cancelacion_reserva_horas')->default(2);
            $table->unsignedSmallInteger('minutos_sin_pago')->default(30);
            $table->timestampsTz();
        });

        Schema::create('horarios_atencion', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('empresa_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('dia_semana'); // ISO-8601: 1 = lunes … 7 = domingo
            $table->time('apertura');
            $table->time('cierre');
            $table->boolean('activo')->default(true);
            $table->timestampsTz();

            $table->unique(['empresa_id', 'dia_semana']);
        });

        Schema::create('cierres_especiales', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('empresa_id')->constrained()->cascadeOnDelete();
            $table->date('fecha');
            $table->string('motivo', 200);
            $table->timestampsTz();

            $table->unique(['empresa_id', 'fecha']);
        });

        DB::statement('ALTER TABLE configuraciones ADD CONSTRAINT configuraciones_valores_positivos CHECK (
            corte_pedidos_minutos >= 0 AND limite_personas_grupo > 0 AND duracion_reserva_minutos > 0
            AND minutos_sin_pago > 0)');
        DB::statement('ALTER TABLE horarios_atencion ADD CONSTRAINT horarios_dia_valido CHECK (dia_semana BETWEEN 1 AND 7)');
        DB::statement('ALTER TABLE horarios_atencion ADD CONSTRAINT horarios_cierre_posterior CHECK (cierre > apertura)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cierres_especiales');
        Schema::dropIfExists('horarios_atencion');
        Schema::dropIfExists('configuraciones');
    }
};
