<?php

namespace App\Services;

use App\Models\Animal;
use Illuminate\Database\Eloquent\Collection;

class AnimalService
{
    public function getAll(): Collection
    {
        return Animal::with(['user', 'vaccinations', 'appointments'])->get();
    }

    public function getById(int $id): Animal
    {
        return Animal::with(['user', 'vaccinations', 'appointments'])->findOrFail($id);
    }

    public function getByOwner(int $userId): Collection
    {
        return Animal::where('user_id', $userId)
            ->with(['vaccinations', 'appointments'])
            ->get();
    }

    public function create(array $data): Animal
    {
        return Animal::create($data);
    }

    public function update(int $id, array $data): Animal
    {
        $animal = $this->getById($id);
        $animal->update($data);

        return $animal;
    }

    public function delete(int $id): bool
    {
        $animal = $this->getById($id);

        return $animal->delete();
    }
}
