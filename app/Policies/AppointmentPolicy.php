<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $this->isAssignedVet($user, $appointment)
            || $this->isOwner($user, $appointment)
            || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isOwner() || $user->isAdmin();
    }

    /** Déplacer ou modifier un rendez-vous : réservé au vétérinaire (US-22). */
    public function update(User $user, Appointment $appointment): bool
    {
        if (! $appointment->isEditable()) {
            return false; // §7 : un rendez-vous terminé est immuable.
        }

        return $this->isAssignedVet($user, $appointment) || $user->isAdmin();
    }

    /** Confirmer le créneau proposé : réservé au propriétaire (US-13). */
    public function confirm(User $user, Appointment $appointment): bool
    {
        return $this->isOwner($user, $appointment) && $appointment->isEditable();
    }

    /** Annuler : propriétaire (US-14) ou vétérinaire assigné (US-22). */
    public function cancel(User $user, Appointment $appointment): bool
    {
        if (! $appointment->status->isCancellable()) {
            return false;
        }

        return $this->isOwner($user, $appointment)
            || $this->isAssignedVet($user, $appointment)
            || $user->isAdmin();
    }

    /** Modifier la priorité proposée par l'IA : vétérinaire uniquement (US-17). */
    public function overridePriority(User $user, Appointment $appointment): bool
    {
        return ($user->isVeterinarian() || $user->isAdmin()) && $appointment->isEditable();
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return $user->isAdmin();
    }

    private function isAssignedVet(User $user, Appointment $appointment): bool
    {
        return $appointment->veterinarian_id !== null
            && $user->id === $appointment->veterinarian_id;
    }

    private function isOwner(User $user, Appointment $appointment): bool
    {
        return $user->id === $appointment->animal?->user_id;
    }
}
