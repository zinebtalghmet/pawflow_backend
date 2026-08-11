<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    // HasApiTokens est requis par le garde auth:sanctum de l'API REST.
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'phone',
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
            'role' => UserRole::class,
        ];
    }

    // --- Relations ---------------------------------------------------------

    /** Animaux possédés (rôle propriétaire). */
    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class);
    }

    /** Horaires de consultation (rôle vétérinaire). */
    public function availabilities(): HasMany
    {
        return $this->hasMany(Availability::class, 'veterinarian_id');
    }

    /** Rendez-vous où cet utilisateur est le vétérinaire assigné. */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'veterinarian_id');
    }

    /** Consultations rédigées par ce vétérinaire. */
    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class, 'veterinarian_id');
    }

    // --- Helpers -----------------------------------------------------------

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    public function isVeterinarian(): bool
    {
        return $this->role === UserRole::Veterinarian;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    // --- Scopes ------------------------------------------------------------

    public function scopeVeterinarians(Builder $query): Builder
    {
        return $query->where('role', UserRole::Veterinarian);
    }

    public function scopeOwners(Builder $query): Builder
    {
        return $query->where('role', UserRole::Owner);
    }
}
