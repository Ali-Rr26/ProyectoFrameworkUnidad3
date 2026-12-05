<?php

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Enums\MetodoPago;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('empresa_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('codigo', 20);
            $table->string('estado', 20)->default(EstadoPedido::Pendiente->value);
            // Importe cobrado y auditado: se calcula en el servicio y no se recalcula (reglas/08).
            $table->decimal('total', 10, 2);
            $table->string('notas', 500)->nullable();
            // Evita pedidos duplicados por doble clic o reintento (reglas/09).
            $table->uuid('idempotency_key');
            $table->timestampsTz();

            $table->unique(['empresa_id', 'codigo']);
            $table->unique(['empresa_id', 'id']);
            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['empresa_id', 'estado', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('pedido_items', function (Blueprint $table) {
            $table->id();
            // Necesario para las FK compuestas (desnormalización justificada, reglas/08).
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('pedido_id');
            $table->unsignedBigInteger('producto_id');
            $table->unsignedSmallInteger('cantidad');
            // Precio histórico: el del producto puede cambiar después (reglas/08).
            $table->decimal('precio_unitario', 10, 2);
            $table->timestampsTz();

            $table->unique(['pedido_id', 'producto_id']);
            $table->index('producto_id');
            $table->index('empresa_id');
        });

        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('pedido_id');
            $table->string('metodo', 20);
            $table->string('estado', 20)->default(EstadoPago::Pendiente->value);
            $table->decimal('monto', 10, 2);
            $table->string('referencia', 100)->nullable();
            $table->string('comprobante_path', 255)->nullable();
            // Nunca número completo, CVV ni vencimiento (spec §1.5).
            $table->char('ultimos4', 4)->nullable();
            $table->uuid('idempotency_key')->nullable()->unique();
            $table->timestampsTz();

            $table->index(['empresa_id', 'estado', 'created_at']);
            $table->index('pedido_id');
        });

        Schema::create('historial_estados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained()->restrictOnDelete();
            $table->morphs('estadoable');
            $table->string('de', 20)->nullable();
            $table->string('a', 20);
            // Nullable: transiciones del sistema (pasarela, tareas programadas).
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('motivo', 500)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index('user_id');
        });

        $estadosPedido = "'".implode("','", EstadoPedido::valores())."'";
        $estadosPago = "'".implode("','", EstadoPago::valores())."'";
        $metodos = "'".implode("','", MetodoPago::valores())."'";

        // Schema Builder no soporta FK compuestas, CHECK ni índices parciales.
        DB::statement("ALTER TABLE pedidos ADD CONSTRAINT pedidos_estado_valido CHECK (estado IN ({$estadosPedido}))");
        DB::statement('ALTER TABLE pedidos ADD CONSTRAINT pedidos_total_positivo CHECK (total > 0)');
        DB::statement('ALTER TABLE pedido_items ADD CONSTRAINT pedido_items_cantidad_positiva CHECK (cantidad > 0)');
        DB::statement('ALTER TABLE pedido_items ADD CONSTRAINT pedido_items_precio_positivo CHECK (precio_unitario > 0)');
        DB::statement('ALTER TABLE pedido_items ADD CONSTRAINT pedido_items_pedido_misma_empresa
            FOREIGN KEY (empresa_id, pedido_id) REFERENCES pedidos (empresa_id, id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE pedido_items ADD CONSTRAINT pedido_items_producto_misma_empresa
            FOREIGN KEY (empresa_id, producto_id) REFERENCES productos (empresa_id, id) ON DELETE RESTRICT');
        DB::statement("ALTER TABLE pagos ADD CONSTRAINT pagos_estado_valido CHECK (estado IN ({$estadosPago}))");
        DB::statement("ALTER TABLE pagos ADD CONSTRAINT pagos_metodo_valido CHECK (metodo IN ({$metodos}))");
        DB::statement('ALTER TABLE pagos ADD CONSTRAINT pagos_monto_positivo CHECK (monto > 0)');
        DB::statement("ALTER TABLE pagos ADD CONSTRAINT pagos_ultimos4_digitos CHECK (ultimos4 IS NULL OR ultimos4 ~ '^[0-9]{4}$')");
        DB::statement('ALTER TABLE pagos ADD CONSTRAINT pagos_pedido_misma_empresa
            FOREIGN KEY (empresa_id, pedido_id) REFERENCES pedidos (empresa_id, id) ON DELETE RESTRICT');
        // A lo sumo un pago vigente por pedido: impide cobrar dos veces (los rechazados no cuentan).
        DB::statement("CREATE UNIQUE INDEX pagos_un_vigente_por_pedido ON pagos (pedido_id) WHERE estado <> 'rechazado'");
        DB::statement('CREATE INDEX historial_estados_empresa_idx ON historial_estados (empresa_id, created_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_estados');
        Schema::dropIfExists('pagos');
        Schema::dropIfExists('pedido_items');
        Schema::dropIfExists('pedidos');
    }
};
