<?php

namespace App\Models;

use App\Enums\Rol;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'slug', 'nivel', 'requiere_empresa'])]
class Role extends Model
{
    protected function casts(): array
    {
        return [
            'nivel' => 'integer',
            'requiere_empresa' => 'boolean',
        ];
    }

    public static function porRol(Rol $rol): self
    {
        return static::query()->where('slug', $rol->value)->firstOrFail();
    }

    /**
     * Roles de personal que `$actor` puede asignar: solo de rango inferior al suyo
     * (prevención de escalada, spec §4.9.5).
     *
     * @return list<string>
     */
    public static function slugsAsignablesPor(?User $actor): array
    {
        if ($actor === null) {
            return [];
        }

        return static::query()
            ->where('requiere_empresa', true)
            ->where('nivel', '<', $actor->nivel())
            ->pluck('slug')
            ->all();
    }

    public function esRol(Rol $rol): bool
    {
        return $this->slug === $rol->value;
    }

    /** @return BelongsToMany<Permission, $this> */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    /** @return HasMany<User, $this> */
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
