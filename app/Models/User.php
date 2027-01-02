<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, \Laravel\Sanctum\HasApiTokens;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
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
        ];
    }

    public function isOwner(): bool
    {
        return $this->hasRole('pemilik');
    }

    public function isStaff(): bool
    {
        return $this->hasRole('staf');
    }

    public function hasRole(string $role): bool
    {
        return $this->normalizedRole($this->role) === $this->normalizedRole($role);
    }

    private function normalizedRole(string $role): string
    {
        return match ($role) {
            'admin' => 'pemilik',
            'user' => 'staf',
            default => $role,
        };
    }
}
