<?php

namespace App\Enums;

enum Priority: string
{
    case Routine = 'routine';
    case Priority = 'priority';
    case Emergency = 'emergency';

    public function label(): string
    {
        return match ($this) {
            self::Routine => 'Routine',
            self::Priority => 'Prioritaire',
            self::Emergency => 'Urgence',
        };
    }

    /**
     * Délai maximum d'attribution d'un créneau, en heures.
     *
     * Cahier des charges §5 : routine = prochain créneau libre (aucune limite),
     * prioritaire = sous 48h, urgence = disponible le jour même.
     */
    public function maxDelayInHours(): ?int
    {
        return match ($this) {
            self::Routine => null,
            self::Priority => 48,
            self::Emergency => 24,
        };
    }

    /** Une urgence déclenche une notification immédiate au vétérinaire (US-29). */
    public function notifiesVeterinarian(): bool
    {
        return $this === self::Emergency;
    }

    /** Ordre de tri du planning : l'urgence remonte en tête (US-21). */
    public function weight(): int
    {
        return match ($this) {
            self::Emergency => 3,
            self::Priority => 2,
            self::Routine => 1,
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Routine => 'gray',
            self::Priority => 'orange',
            self::Emergency => 'red',
        };
    }
}
