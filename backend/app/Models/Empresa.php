<?php

namespace App\Models;

use Database\Factories\EmpresaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['nombre', 'slug', 'ruc', 'email', 'telefono', 'direccion', 'zona_horaria', 'logo_path', 'activa'])]
class Empresa extends Model
{
    /** @use HasFactory<EmpresaFactory> */
    use HasFactory, HasUuids;

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return ['activa' => 'boolean'];
    }

    /** @param  Builder<Empresa>  $query */
    public function scopeActivas(Builder $query): void
    {
        $query->where('activa', true);
    }

    /** @return HasMany<User, $this> */
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasOne<Configuracion, $this> */
    public function configuracion(): HasOne
    {
        return $this->hasOne(Configuracion::class);
    }

    /** @return HasMany<HorarioAtencion, $this> */
    public function horarios(): HasMany
    {
        return $this->hasMany(HorarioAtencion::class);
    }

    /** @return HasMany<CierreEspecial, $this> */
    public function cierresEspeciales(): HasMany
    {
        return $this->hasMany(CierreEspecial::class);
    }

    /** @return HasMany<AuditLog, $this> */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
