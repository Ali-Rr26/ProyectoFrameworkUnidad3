<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('nombre', 120);
            $table->string('slug', 120)->unique();
            $table->string('ruc', 13)->unique();
            $table->string('email', 255);
            $table->string('telefono', 20)->nullable();
            $table->string('direccion', 255)->nullable();
            $table->string('zona_horaria', 64)->default('America/Guayaquil');
            $table->string('logo_path', 255)->nullable();
            $table->boolean('activa')->default(true);
            $table->timestampsTz();

            $table->index(['activa', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresas');
    }
};
