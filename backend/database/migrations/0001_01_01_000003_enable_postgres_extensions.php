<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * btree_gist permite restricciones EXCLUDE que combinan igualdad (mesa_id)
 * con solapamiento de rangos (periodo), usadas para impedir reservas dobles.
 * Es una extensión "trusted": el dueño de la base puede crearla.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
    }

    public function down(): void
    {
        DB::statement('DROP EXTENSION IF EXISTS btree_gist');
    }
};
