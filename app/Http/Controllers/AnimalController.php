<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAnimalRequest;
use App\Http\Requests\UpdateAnimalRequest;
use App\Models\Animal;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Epic 2 — Gestion des animaux (US-05 → US-09).
 *
 * Règle métier §7 : le propriétaire n'accède qu'à ses propres animaux. Le
 * rattachement se fait toujours depuis l'utilisateur authentifié, jamais depuis
 * le formulaire. Le vétérinaire dispose d'un accès en lecture pour préparer ses
 * consultations (voir AnimalPolicy).
 */
class AnimalController extends Controller
{
    use AuthorizesRequests;

    /** US-06 : consulter mes animaux. */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Animal::class);

        $user = $request->user();
        $seesEverything = $user->isVeterinarian() || $user->isAdmin();

        $animals = Animal::query()
            ->unless($seesEverything, fn ($query) => $query->where('user_id', $user->id))
            ->with('user')
            ->withCount(['medicalRecords', 'vaccinations', 'appointments'])
            ->orderBy('name')
            ->get();

        return view('animals.index', [
            'animals' => $animals,
            'seesEverything' => $seesEverything,
        ]);
    }

    /** US-05 : formulaire d'ajout. */
    public function create(): View
    {
        $this->authorize('create', Animal::class);

        return view('animals.create');
    }

    /** US-05 : enregistrer l'animal (rattaché à l'utilisateur authentifié). */
    public function store(StoreAnimalRequest $request): RedirectResponse
    {
        // Le user_id vient de la session, pas de la requête : impossible de créer
        // un animal au nom d'un autre propriétaire.
        $animal = $request->user()->animals()->create($request->validated());

        return redirect()
            ->route('animals.show', $animal)
            ->with('status', "{$animal->name} a bien été ajouté à vos animaux.");
    }

    /** Fiche détaillée d'un animal (US-06). */
    public function show(Animal $animal): View
    {
        $this->authorize('view', $animal);

        $animal->load('user')->loadCount(['medicalRecords', 'vaccinations']);

        return view('animals.show', [
            'animal' => $animal,
            'appointments' => $animal->appointments()
                ->latest('created_at')
                ->take(5)
                ->get(),
        ]);
    }

    /** US-07 : formulaire de modification. */
    public function edit(Animal $animal): View
    {
        $this->authorize('update', $animal);

        return view('animals.edit', ['animal' => $animal]);
    }

    /** US-07 : enregistrer la modification. */
    public function update(UpdateAnimalRequest $request, Animal $animal): RedirectResponse
    {
        $animal->update($request->validated());

        return redirect()
            ->route('animals.show', $animal)
            ->with('status', "Les informations de {$animal->name} ont été mises à jour.");
    }

    /** US-08 : supprimer un animal. */
    public function destroy(Animal $animal): RedirectResponse
    {
        $this->authorize('delete', $animal);

        $name = $animal->name;
        $animal->delete();

        return redirect()
            ->route('animals.index')
            ->with('status', "{$name} a été supprimé de vos animaux.");
    }

    /** US-09 : consulter le dossier médical (consultations + vaccinations). */
    public function medicalRecord(Animal $animal): View
    {
        $this->authorize('view', $animal);

        return view('animals.medical-record', [
            'animal' => $animal,
            // Du plus récent au plus ancien : le dernier passage en premier.
            'records' => $animal->medicalRecords()
                ->with('veterinarian')
                ->latestFirst()
                ->orderByDesc('id')
                ->get(),
            'vaccinations' => $animal->vaccinations()
                ->with('veterinarian')
                ->orderByDesc('vaccination_date')
                ->get(),
        ]);
    }
}
