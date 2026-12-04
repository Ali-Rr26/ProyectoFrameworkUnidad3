<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            // Nullable solo para acciones de plataforma del Superadmin (spec §1.8).
            $table->foreignId('empresa_id')->nullable()->constrained()->restrictOnDelete();
            // Nullable: un inicio de sesión fallido puede no tener usuario.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('accion', 60);
            $table->nullableMorphs('entidad');
            $table->jsonb('valores_antes')->nullable();
            $table->jsonb('valores_despues')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['empresa_id', 'created_at']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
