<?php

namespace App\Policies;

use App\Models\User;

class AnimalPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, $animal): bool
    {
        return $user->id === $animal->id_user || $user->role === 'admin';
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'owner']);
    }

    public function update(User $user, $animal): bool
    {
        return $user->id === $animal->id_user || $user->role === 'admin';
    }

    public function delete(User $user, $animal): bool
    {
        return $user->id === $animal->id_user || $user->role === 'admin';
    }
}
