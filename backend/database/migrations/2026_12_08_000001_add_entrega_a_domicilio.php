<?php

use App\Enums\EstadoPedido;
use App\Enums\TipoEntrega;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Entrega a domicilio (caso práctico U3 T4): zonas con recargo por empresa, libreta de
 * direcciones del cliente y datos de entrega en el pedido. Se aplica sobre datos
 * existentes: los pedidos previos quedan como retiro con subtotal = total.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuraciones', function (Blueprint $table) {
            $table->boolean('entrega_domicilio')->default(false);
            $table->decimal('pedido_minimo_domicilio', 10, 2)->default(0);
            $table->decimal('envio_gratis_desde', 10, 2)->nullable();
        });

        Schema::create('zonas_envio', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('empresa_id')->constrained()->cascadeOnDelete();
            $table->string('nombre', 100);
            $table->decimal('costo', 10, 2);
            $table->boolean('activa')->default(true);
            $table->timestampsTz();

            $table->unique(['empresa_id', 'nombre']);
            $table->unique(['empresa_id', 'id']);
        });

        // Del cliente (no de una empresa): la empresa solo ve la copia guardada en sus pedidos.
        Schema::create('direcciones', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('alias', 50);
            $table->string('calle', 200);
            $table->string('referencia', 200)->nullable();
            $table->string('telefono', 20);
            $table->timestampsTz();

            $table->index('user_id');
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('tipo_entrega', 20)->default(TipoEntrega::Retiro->value);
            $table->decimal('subtotal', 10, 2)->nullable();
            $table->decimal('costo_envio', 10, 2)->default(0);
            $table->unsignedBigInteger('zona_envio_id')->nullable();
            // Copia de la dirección al pedir: si el cliente la edita, el pedido no cambia.
            $table->jsonb('direccion_entrega')->nullable();
            $table->foreignId('repartidor_id')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['empresa_id', 'repartidor_id', 'estado']);
        });

        DB::statement('UPDATE pedidos SET subtotal = total');
        DB::statement('ALTER TABLE pedidos ALTER COLUMN subtotal SET NOT NULL');

        $tipos = "'".implode("','", TipoEntrega::valores())."'";
        $this->reemplazarCheckDeEstados(EstadoPedido::valores());

        DB::statement('ALTER TABLE zonas_envio ADD CONSTRAINT zonas_envio_costo_no_negativo CHECK (costo >= 0)');
        DB::statement('ALTER TABLE configuraciones ADD CONSTRAINT configuraciones_envio_no_negativo CHECK (
            pedido_minimo_domicilio >= 0 AND (envio_gratis_desde IS NULL OR envio_gratis_desde > 0))');
        DB::statement("ALTER TABLE pedidos ADD CONSTRAINT pedidos_tipo_entrega_valido CHECK (tipo_entrega IN ({$tipos}))");
        DB::statement('ALTER TABLE pedidos ADD CONSTRAINT pedidos_total_cuadra CHECK (
            subtotal > 0 AND costo_envio >= 0 AND total = subtotal + costo_envio)');
        DB::statement("ALTER TABLE pedidos ADD CONSTRAINT pedidos_datos_de_entrega CHECK (
            (tipo_entrega = 'retiro' AND costo_envio = 0 AND zona_envio_id IS NULL AND direccion_entrega IS NULL)
            OR (tipo_entrega = 'domicilio' AND zona_envio_id IS NOT NULL AND direccion_entrega IS NOT NULL))");
        // La zona debe ser de la misma empresa que el pedido.
        DB::statement('ALTER TABLE pedidos ADD CONSTRAINT pedidos_zona_misma_empresa
            FOREIGN KEY (empresa_id, zona_envio_id) REFERENCES zonas_envio (empresa_id, id) ON DELETE RESTRICT');
    }

    public function down(): void
    {
        DB::statement("UPDATE pedidos SET estado = 'listo' WHERE estado = 'en_camino'");
        $this->reemplazarCheckDeEstados(array_values(array_diff(EstadoPedido::valores(), [EstadoPedido::EnCamino->value])));

        foreach (['pedidos_zona_misma_empresa', 'pedidos_datos_de_entrega', 'pedidos_total_cuadra', 'pedidos_tipo_entrega_valido'] as $restriccion) {
            DB::statement("ALTER TABLE pedidos DROP CONSTRAINT IF EXISTS {$restriccion}");
        }

        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropIndex(['empresa_id', 'repartidor_id', 'estado']);
            $table->dropConstrainedForeignId('repartidor_id');
            $table->dropColumn(['tipo_entrega', 'subtotal', 'costo_envio', 'zona_envio_id', 'direccion_entrega']);
        });

        Schema::dropIfExists('direcciones');
        Schema::dropIfExists('zonas_envio');

        DB::statement('ALTER TABLE configuraciones DROP CONSTRAINT IF EXISTS configuraciones_envio_no_negativo');
        Schema::table('configuraciones', function (Blueprint $table) {
            $table->dropColumn(['entrega_domicilio', 'pedido_minimo_domicilio', 'envio_gratis_desde']);
        });
    }

    /**
     * El CHECK de estados se reemplaza (no se recrea la tabla): aplicable en producción
     * sin `migrate:fresh`.
     *
     * @param  list<string>  $estados
     */
    private function reemplazarCheckDeEstados(array $estados): void
    {
        DB::statement('ALTER TABLE pedidos DROP CONSTRAINT IF EXISTS pedidos_estado_valido');
        DB::statement("ALTER TABLE pedidos ADD CONSTRAINT pedidos_estado_valido CHECK (estado IN ('".implode("','", $estados)."'))");
    }
};
