<?php

namespace Tests\Feature\Multiempresa;

use App\Models\Empresa;
use App\Models\Mesa;
use App\Support\EmpresaActual;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * La base de datos aísla por empresa aunque la aplicación se salte EmpresaScope
 * (withoutGlobalScopes, DB::table). Se ejecuta con el rol de la aplicación (sin BYPASSRLS).
 */
class RowLevelSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $a;

    private Empresa $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = Empresa::factory()->create();
        $this->b = Empresa::factory()->create();
        Mesa::factory()->for($this->a)->create(['numero' => 1]);
        Mesa::factory()->for($this->b)->create(['numero' => 1]);
        DB::statement('SET LOCAL ROLE '.config('database.connections.pgsql.rls_role', 'cafeterias_app'));
    }

    protected function tearDown(): void
    {
        DB::statement('RESET ROLE');
        parent::tearDown();
    }

    public function test_con_empresa_fijada_solo_se_ven_y_escriben_sus_filas(): void
    {
        app(EmpresaActual::class)->establecer($this->a);

        $this->assertSame(1, DB::table('mesas')->count());
        $this->assertSame(1, Mesa::query()->withoutGlobalScopes()->count());
        $this->assertSame(0, DB::table('mesas')->where('empresa_id', $this->b->id)->update(['capacidad' => 99]));

        $this->expectException(QueryException::class);
        DB::transaction(fn () => DB::table('mesas')->insert([
            'uuid' => (string) str()->uuid(), 'empresa_id' => $this->b->id, 'numero' => 2, 'capacidad' => 4,
            'activa' => true, 'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    public function test_sin_empresa_no_restringe_y_limpiar_quita_el_filtro(): void
    {
        $this->assertSame(2, DB::table('mesas')->count()); // Superadmin, consola, cliente

        app(EmpresaActual::class)->establecer($this->b);
        $this->assertSame((string) $this->b->id, DB::selectOne("select current_setting('app.empresa_id') as v")->v);
        $this->assertSame(1, DB::table('mesas')->count());

        app(EmpresaActual::class)->limpiar();
        $this->assertSame(2, DB::table('mesas')->count());
    }
}
