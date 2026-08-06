<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class UserService
{
    public function getAll(): Collection
    {
        return User::with(['animals', 'availabilities'])->get();
    }

    public function getById(int $id): User
    {
        return User::with(['animals', 'availabilities'])->findOrFail($id);
    }

    public function getByRole(string $role): Collection
    {
        return User::where('role', $role)
            ->with(['animals', 'availabilities'])
            ->get();
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(int $id, array $data): User
    {
        $user = $this->getById($id);
        $user->update($data);

        return $user;
    }

    public function delete(int $id): bool
    {
        $user = $this->getById($id);

        return $user->delete();
    }
}
