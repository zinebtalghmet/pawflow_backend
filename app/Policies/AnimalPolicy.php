<?php

namespace App\Policies;

use App\Models\Animal;
use App\Models\User;

/**
 * Règle métier §7 : un propriétaire n'accède qu'à ses propres animaux.
 * Le vétérinaire y accède en lecture pour préparer ses consultations.
 */
class AnimalPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Animal $animal): bool
    {
        return $this->owns($user, $animal)
            || $user->isVeterinarian()
            || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isOwner() || $user->isAdmin();
    }

    public function update(User $user, Animal $animal): bool
    {
        return $this->owns($user, $animal) || $user->isAdmin();
    }

    public function delete(User $user, Animal $animal): bool
    {
        return $this->owns($user, $animal) || $user->isAdmin();
    }

    private function owns(User $user, Animal $animal): bool
    {
        return $user->id === $animal->user_id;
    }
}
