<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    // Relaciones
    public function creditos()
    {
        return $this->hasMany(Credito::class, 'usuario_id');
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class, 'usuario_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function scopeByRole($query, $role)
    {
        return $query->where('role', $role);
    }

    // Métodos de utilidad
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isCobrador(): bool
    {
        return $this->role === 'cobrador';
    }

    public function isContador(): bool
    {
        return $this->role === 'contador';
    }

    public function canManageCreditos(): bool
    {
        return in_array($this->role, ['admin', 'cobrador']);
    }

    public function canViewReports(): bool
    {
        return in_array($this->role, ['admin', 'contador', 'cobrador']);
    }
}
