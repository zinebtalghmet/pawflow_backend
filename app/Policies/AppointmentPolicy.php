<?php

namespace App\Policies;

use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, $appointment): bool
    {
        return $user->id === $appointment->id_veterinarian ||
               $user->id === $appointment->animal->id_user ||
               $user->role === 'admin';
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'owner']);
    }

    public function update(User $user, $appointment): bool
    {
        return $user->id === $appointment->id_veterinarian || $user->role === 'admin';
    }

    public function delete(User $user, $appointment): bool
    {
        return $user->role === 'admin';
    }
}
