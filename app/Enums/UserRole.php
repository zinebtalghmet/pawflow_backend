<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Veterinarian = 'veterinarian';
    case Owner = 'owner';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Veterinarian => 'Vétérinaire',
            self::Owner => 'Propriétaire',
        };
    }
}
