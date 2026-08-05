<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    /** Demande créée, analyse IA en file d'attente (US-10, US-11). */
    case PendingAnalysis = 'pending_analysis';

    /** L'IA a répondu, un créneau a été proposé au propriétaire (US-12). */
    case SlotProposed = 'slot_proposed';

    /** Le propriétaire a accepté le créneau (US-13). */
    case Confirmed = 'confirmed';

    /** Annulé par le propriétaire (US-14) ou le vétérinaire (US-22). */
    case Cancelled = 'cancelled';

    /** Consultation effectuée : le rendez-vous devient immuable (§7). */
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::PendingAnalysis => "En cours d'analyse",
            self::SlotProposed => 'Créneau proposé',
            self::Confirmed => 'Confirmé',
            self::Cancelled => 'Annulé',
            self::Completed => 'Terminé',
        };
    }

    /** Règle métier §7 : un rendez-vous terminé est immuable. */
    public function isEditable(): bool
    {
        return $this !== self::Completed;
    }

    public function isCancellable(): bool
    {
        return in_array($this, [self::PendingAnalysis, self::SlotProposed, self::Confirmed], true);
    }

    /** Le rendez-vous occupe-t-il réellement une place dans le planning ? */
    public function occupiesSlot(): bool
    {
        return in_array($this, [self::SlotProposed, self::Confirmed, self::Completed], true);
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::PendingAnalysis => 'yellow',
            self::SlotProposed => 'blue',
            self::Confirmed => 'green',
            self::Cancelled => 'gray',
            self::Completed => 'indigo',
        };
    }
}
