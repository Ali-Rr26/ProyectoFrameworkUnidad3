<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mesas', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('empresa_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('numero');
            $table->unsignedSmallInteger('capacidad');
            $table->string('zona', 60)->nullable();
            $table->boolean('activa')->default(true);
            $table->timestampsTz();

            $table->unique(['empresa_id', 'numero']);
            // Destino de las FK compuestas de bloqueos y reserva_mesa.
            $table->unique(['empresa_id', 'id']);
        });

        // Mesa bloqueada en una franja (mesa dañada, evento privado): spec §4.9.2 punto 5.
        Schema::create('bloqueos_mesa', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('empresa_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('mesa_id');
            $table->string('motivo', 200);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestampsTz();

            $table->index('mesa_id');
            $table->index('user_id');
        });

        DB::statement('ALTER TABLE mesas ADD CONSTRAINT mesas_numero_positivo CHECK (numero > 0)');
        DB::statement('ALTER TABLE mesas ADD CONSTRAINT mesas_capacidad_positiva CHECK (capacidad > 0)');

        // Schema Builder no soporta tstzrange ni FK compuestas.
        DB::statement('ALTER TABLE bloqueos_mesa ADD COLUMN periodo tstzrange NOT NULL');
        DB::statement('ALTER TABLE bloqueos_mesa ADD CONSTRAINT bloqueos_periodo_no_vacio CHECK (NOT isempty(periodo))');
        DB::statement('ALTER TABLE bloqueos_mesa ADD CONSTRAINT bloqueos_mesa_misma_empresa
            FOREIGN KEY (empresa_id, mesa_id) REFERENCES mesas (empresa_id, id) ON DELETE CASCADE');
        // Consultas de solapamiento por mesa (disponibilidad de reservas, Fase 5).
        DB::statement('CREATE INDEX bloqueos_mesa_periodo_idx ON bloqueos_mesa USING gist (mesa_id, periodo)');
    }

    public function down(): void
    {
        Schema::dropIfExists('bloqueos_mesa');
        Schema::dropIfExists('mesas');
    }
};
