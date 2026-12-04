<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('empresa_id')->constrained()->restrictOnDelete();
            $table->string('nombre', 80);
            $table->string('slug', 80);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activa')->default(true);
            $table->timestampsTz();

            $table->unique(['empresa_id', 'slug']);
            // Destino de la FK compuesta de productos (spec §1.8, punto 4).
            $table->unique(['empresa_id', 'id']);
            $table->index(['empresa_id', 'activa', 'orden']);
        });

        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('empresa_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('categoria_id');
            $table->string('nombre', 120);
            $table->string('slug', 120);
            $table->string('descripcion', 500)->nullable();
            $table->decimal('precio', 10, 2);
            $table->string('imagen_path', 255)->nullable();
            // Nullable: sin control de stock (se prepara al momento).
            $table->unsignedInteger('stock')->nullable();
            $table->boolean('disponible')->default(true);
            $table->timestampsTz();

            $table->unique(['empresa_id', 'slug']);
            // Destino de las FK compuestas de pedido_items (Fase 4).
            $table->unique(['empresa_id', 'id']);
            $table->index(['empresa_id', 'categoria_id', 'nombre']);
            $table->index('categoria_id');
        });

        // FK compuesta: un producto solo puede usar categorías de su misma empresa.
        DB::statement('ALTER TABLE productos ADD CONSTRAINT productos_categoria_misma_empresa
            FOREIGN KEY (empresa_id, categoria_id) REFERENCES categorias (empresa_id, id) ON DELETE RESTRICT');
        DB::statement('ALTER TABLE productos ADD CONSTRAINT productos_precio_positivo CHECK (precio > 0)');
        DB::statement('ALTER TABLE productos ADD CONSTRAINT productos_stock_no_negativo CHECK (stock IS NULL OR stock >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
        Schema::dropIfExists('categorias');
    }
};
