<?php

namespace App\Models;

use App\Enums\Permiso;
use App\Enums\Rol;
use App\Models\Concerns\TieneUuid;
use App\Notifications\RestablecerContrasena;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Tabla global (spec §1.8): `empresa_id` solo para el personal. El aislamiento del
 * personal se verifica en UserPolicy, no con EmpresaScope, porque los Clientes son
 * compartidos entre empresas.
 */
#[Fillable(['nombre', 'email', 'telefono', 'password', 'role_id', 'empresa_id', 'is_active'])]
#[Hidden(['id', 'password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, TieneUuid;

    /** El rol se usa en cada autorización: se carga siempre junto al usuario. */
    protected $with = ['role'];

    /** Igual que el default de la columna: sin esto, el modelo recién creado devuelve `activo: null`. */
    protected $attributes = ['is_active' => true];

    /** @var list<string>|null Permisos cacheados durante la petición (spec §4.9.6). */
    private ?array $permisosCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /** @return Attribute<string, string> */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => mb_strtolower(trim($value)));
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** @return BelongsTo<Empresa, $this> */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    /** @return HasMany<Pedido, $this> */
    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }

    /** @return HasMany<Reserva, $this> */
    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }

    /** @return HasMany<Direccion, $this> */
    public function direcciones(): HasMany
    {
        return $this->hasMany(Direccion::class);
    }

    /** @return HasMany<AuditLog, $this> */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /** @return list<string> */
    public function permisos(): array
    {
        return $this->permisosCache ??= $this->role->permissions()->pluck('slug')->all();
    }

    public function tienePermiso(Permiso $permiso): bool
    {
        return in_array($permiso->value, $this->permisos(), true);
    }

    /** Única comprobación de rol permitida: la usa Gate::before (spec §4.9.6). */
    public function esSuperadmin(): bool
    {
        return $this->role->esRol(Rol::Superadmin);
    }

    public function nivel(): int
    {
        return $this->role->nivel;
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new RestablecerContrasena($token));
    }
}
