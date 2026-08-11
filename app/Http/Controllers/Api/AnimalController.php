<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreAnimalRequest;
use App\Http\Requests\UpdateAnimalRequest;
use App\Models\Animal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Animaux
 *
 * Gestion des animaux d'un propriétaire (Epic 2).
 *
 * Un propriétaire ne voit et ne modifie que ses propres animaux. Un
 * vétérinaire accède en lecture à l'ensemble du cabinet pour préparer ses
 * consultations.
 */
class AnimalController extends Controller
{
    /**
     * Lister les animaux
     *
     * Renvoie les animaux du propriétaire authentifié. Pour un vétérinaire ou
     * un administrateur, renvoie ceux de tout le cabinet.
     *
     * @authenticated
     *
     * @response 200 scenario="Succès" {"success":true,"message":"Success","data":[{"id":1,"user_id":2,"name":"Rex","species":"chien","breed":"Berger allemand","gender":"male","birth_date":"2022-05-02","weight":"32.40","notes":null}]}
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Animal::query();

        // Sans ce filtre, n'importe quel compte connecté listerait les animaux
        // de tous les propriétaires.
        if ($user->isOwner()) {
            $query->where('user_id', $user->id);
        }

        $animals = $query
            ->with(['vaccinations', 'appointments'])
            ->orderBy('name')
            ->get();

        return $this->success($animals);
    }

    /**
     * Enregistrer un animal
     *
     * Le propriétaire est toujours l'utilisateur authentifié : il n'est pas
     * accepté depuis la requête.
     *
     * @authenticated
     *
     * @response 201 scenario="Créé" {"success":true,"message":"Animal créé avec succès","data":{"id":3,"user_id":2,"name":"Mia","species":"chat"}}
     * @response 422 scenario="Validation" {"message":"Le champ nom est obligatoire.","errors":{"name":["Le champ nom est obligatoire."]}}
     */
    public function store(StoreAnimalRequest $request): JsonResponse
    {
        $animal = $request->user()->animals()->create($request->validated());
        $animal->load(['vaccinations', 'appointments']);

        return $this->success($animal, 'Animal créé avec succès', 201);
    }

    /**
     * Afficher un animal
     *
     * @authenticated
     *
     * @urlParam animal integer required L'identifiant de l'animal. Example: 1
     *
     * @response 403 scenario="Animal d'un autre propriétaire" {"message":"This action is unauthorized."}
     */
    public function show(Animal $animal): JsonResponse
    {
        $this->authorize('view', $animal);

        $animal->load(['vaccinations', 'appointments', 'medicalRecords']);

        return $this->success($animal);
    }

    /**
     * Modifier un animal
     *
     * @authenticated
     *
     * @urlParam animal integer required L'identifiant de l'animal. Example: 1
     */
    public function update(UpdateAnimalRequest $request, Animal $animal): JsonResponse
    {
        $animal->update($request->validated());
        $animal->load(['vaccinations', 'appointments']);

        return $this->success($animal, 'Animal mis à jour avec succès');
    }

    /**
     * Supprimer un animal
     *
     * @authenticated
     *
     * @urlParam animal integer required L'identifiant de l'animal. Example: 1
     */
    public function destroy(Animal $animal): JsonResponse
    {
        $this->authorize('delete', $animal);

        $animal->delete();

        return $this->success(null, 'Animal supprimé avec succès');
    }
}
