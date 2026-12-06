<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXPLAIN ANALYZE (Fase 8): las reservas del día sin filtro de estado (pantalla del
 * Operador y reporte de reservas) solo usaban `empresa_id` del índice y filtraban
 * `inicio` fila por fila. Este índice resuelve el rango por fecha.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table): void {
            $table->index(['empresa_id', 'inicio']);
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table): void {
            $table->dropIndex(['empresa_id', 'inicio']);
        });
    }
};
