<?php

namespace Tests\Feature\Catalogo;

use App\Enums\Rol;
use App\Models\AuditLog;
use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\Mesa;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** CRUD de catálogo y mesas (Administrador): permisos, validación y aislamiento. */
class CatalogoAdminTest extends TestCase
{
    use RefreshDatabase;

    /** PNG de 1×1 px: no requiere la extensión GD. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private Empresa $empresa;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->empresa = Empresa::factory()->create();
        $this->admin = $this->personal(Rol::Administrador, $this->empresa);
    }

    public function test_administrador_crea_categoria_y_producto_con_slug_unico(): void
    {
        $categoria = $this->actingAs($this->admin)->postJson('/api/app/categorias', ['nombre' => 'Bebidas calientes'])
            ->assertCreated()->assertJsonPath('data.slug', 'bebidas-calientes')->json('data.uuid');

        $datos = ['categoria' => $categoria, 'nombre' => 'Café pasado', 'precio' => '1.75', 'stock' => 10];
        $this->actingAs($this->admin)->postJson('/api/app/productos', $datos)
            ->assertCreated()
            ->assertJsonPath('data.slug', 'cafe-pasado')
            ->assertJsonPath('data.precio', '1.75')
            ->assertJsonPath('data.categoria.uuid', $categoria)
            ->assertJsonMissingPath('data.id');
        $this->actingAs($this->admin)->postJson('/api/app/productos', $datos)
            ->assertCreated()->assertJsonPath('data.slug', 'cafe-pasado-2');

        $this->assertSame(2, $this->empresa->productos()->count());
    }

    public function test_validacion_de_producto_y_categoria_de_otra_empresa(): void
    {
        $ajena = Categoria::factory()->create();

        $this->actingAs($this->admin)->postJson('/api/app/productos', [
            'categoria' => $ajena->uuid, 'nombre' => 'X', 'precio' => '0', 'stock' => -1,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['categoria', 'nombre', 'precio', 'stock'])
            ->assertJsonPath('errors.categoria.0', 'El valor seleccionado en categoría no existe.');
    }

    public function test_cambio_de_precio_se_audita(): void
    {
        $producto = Producto::factory()->for(Categoria::factory()->for($this->empresa))->create(['empresa_id' => $this->empresa->id, 'precio' => '2.00']);

        $this->actingAs($this->admin)->patchJson("/api/app/productos/{$producto->uuid}", ['precio' => '2.50'])
            ->assertOk()->assertJsonPath('data.precio', '2.50');

        $log = AuditLog::query()->where('accion', 'precio_cambiado')->sole();
        $this->assertSame(['precio' => '2.00'], $log->valores_antes);
        $this->assertSame(['precio' => '2.50'], $log->valores_despues);
    }

    public function test_no_se_elimina_categoria_con_productos(): void
    {
        $categoria = Categoria::factory()->for($this->empresa)->create();
        Producto::factory()->for($categoria)->create();

        $this->actingAs($this->admin)->deleteJson("/api/app/categorias/{$categoria->uuid}")
            ->assertStatus(409)->assertJsonPath('code', 'OPERACION_NO_PERMITIDA');
    }

    public function test_operador_y_supervisor_consultan_pero_no_gestionan_el_catalogo(): void
    {
        $this->getJson('/api/app/categorias')->assertUnauthorized();
        $categoria = Categoria::factory()->for($this->empresa)->create();

        foreach ([Rol::Operador, Rol::Supervisor] as $rol) {
            $actor = $this->personal($rol, $this->empresa);
            $this->actingAs($actor)->getJson('/api/app/categorias')->assertOk();
            $this->actingAs($actor)->postJson('/api/app/categorias', ['nombre' => 'Nueva'])->assertForbidden();
            $this->actingAs($actor)->patchJson("/api/app/categorias/{$categoria->uuid}", ['nombre' => 'Otra'])->assertForbidden();
            $this->actingAs($actor)->postJson('/api/app/mesas', ['numero' => 9, 'capacidad' => 4])->assertForbidden();
        }
    }

    public function test_aislamiento_administrador_de_a_no_ve_ni_modifica_catalogo_de_b(): void
    {
        $empresaB = Empresa::factory()->create();
        $categoriaB = Categoria::factory()->for($empresaB)->create();
        $productoB = Producto::factory()->for($categoriaB)->create();
        $mesaB = Mesa::factory()->for($empresaB)->create();
        Categoria::factory()->for($this->empresa)->create();

        $this->actingAs($this->admin)->getJson('/api/app/categorias')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonMissing(['uuid' => $categoriaB->uuid]);
        $this->actingAs($this->admin)->getJson('/api/app/productos')->assertOk()->assertJsonCount(0, 'data');

        $this->actingAs($this->admin)->getJson("/api/app/productos/{$productoB->uuid}")->assertNotFound();
        $this->actingAs($this->admin)->patchJson("/api/app/productos/{$productoB->uuid}", ['precio' => '1.00'])->assertNotFound();
        $this->actingAs($this->admin)->deleteJson("/api/app/categorias/{$categoriaB->uuid}")->assertNotFound();
        $this->actingAs($this->admin)->patchJson("/api/app/mesas/{$mesaB->uuid}", ['capacidad' => 2])->assertNotFound();
        $this->actingAs($this->admin)->deleteJson("/api/app/mesas/{$mesaB->uuid}")->assertNotFound();

        $this->assertSame((string) $productoB->precio, (string) $productoB->fresh()->precio);
        $this->assertNotNull($mesaB->fresh());
    }

    public function test_mesas_con_numero_unico_por_empresa(): void
    {
        Mesa::factory()->for(Empresa::factory())->create(['numero' => 1]); // otra empresa puede repetir

        $this->actingAs($this->admin)->postJson('/api/app/mesas', ['numero' => 1, 'capacidad' => 4, 'zona' => 'Terraza'])
            ->assertCreated()->assertJsonPath('data.numero', 1);
        $this->actingAs($this->admin)->postJson('/api/app/mesas', ['numero' => 1, 'capacidad' => 0])
            ->assertStatus(422)->assertJsonValidationErrors(['numero', 'capacidad']);
    }

    public function test_imagen_de_producto_se_guarda_privada_y_se_sirve_por_la_api(): void
    {
        Storage::fake('local');
        $producto = Producto::factory()->for(Categoria::factory()->for($this->empresa))->create(['empresa_id' => $this->empresa->id]);
        $archivo = UploadedFile::fake()->createWithContent('foto.png', base64_decode(self::PNG));

        $url = $this->actingAs($this->admin)->post("/api/app/productos/{$producto->uuid}/imagen", ['imagen' => $archivo], ['Accept' => 'application/json'])
            ->assertOk()->json('data.imagen_url');

        $ruta = $producto->fresh()->imagen_path;
        $this->assertStringStartsWith("empresas/{$this->empresa->id}/productos/", $ruta);
        Storage::disk('local')->assertExists($ruta);
        $this->assertStringStartsWith("/api/public/empresas/{$this->empresa->slug}/productos/{$producto->uuid}/imagen", $url);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->actingAs($this->admin)->deleteJson("/api/app/productos/{$producto->uuid}/imagen")->assertOk()->assertJsonPath('data.imagen_url', null);
        Storage::disk('local')->assertMissing($ruta);
    }

    public function test_imagen_rechaza_archivos_que_no_son_imagenes(): void
    {
        $producto = Producto::factory()->for(Categoria::factory()->for($this->empresa))->create(['empresa_id' => $this->empresa->id]);

        $this->actingAs($this->admin)->post("/api/app/productos/{$producto->uuid}/imagen", [
            'imagen' => UploadedFile::fake()->createWithContent('foto.png', '<?php echo 1;'),
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('imagen');
    }
}
