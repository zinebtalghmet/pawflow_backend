<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreAnimalRequest;
use App\Http\Requests\UpdateAnimalRequest;
use App\Models\Animal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnimalController extends Controller
{
    public function index(): JsonResponse
    {
        $animals = Animal::with(['user', 'vaccinations', 'appointments'])->get();
        return $this->success($animals);
    }

    public function store(StoreAnimalRequest $request): JsonResponse
    {
        $animal = Animal::create($request->validated());
        $animal->load(['user', 'vaccinations', 'appointments']);
        return $this->success($animal, 'Animal créé avec succès', 201);
    }

    public function show(int $id): JsonResponse
    {
        $animal = Animal::with(['user', 'vaccinations', 'appointments'])->findOrFail($id);
        return $this->success($animal);
    }

    public function update(UpdateAnimalRequest $request, int $id): JsonResponse
    {
        $animal = Animal::findOrFail($id);
        $animal->update($request->validated());
        $animal->load(['user', 'vaccinations', 'appointments']);
        return $this->success($animal, 'Animal mis à jour avec succès');
    }

    public function destroy(int $id): JsonResponse
    {
        $animal = Animal::findOrFail($id);
        $animal->delete();
        return $this->success(null, 'Animal supprimé avec succès');
    }
}
