<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVaccinationRequest;
use App\Models\Animal;
use App\Models\User;
use App\Models\Vaccination;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Epic 8 — Vaccination (US-26 ajouter un vaccin, US-27 générer un rappel).
 *
 * Le vétérinaire remplit le carnet, le propriétaire le consulte seulement.
 * L'envoi automatique du rappel est fait par la commande planifiée
 * vaccinations:send-reminders : ici on enregistre juste la date de rappel.
 */
class VaccinationController extends Controller
{
    use AuthorizesRequests;

    /** US-26 : carnet de vaccination de l'animal. */
    public function index(Request $request, Animal $animal): View
    {
        // AnimalPolicy §7 : le propriétaire de l'animal, ou un vétérinaire.
        $this->authorize('view', $animal);

        $animal->load('user');

        $vaccinations = $animal->vaccinations()
            ->with('veterinarian')
            ->orderByDesc('vaccination_date')
            ->orderByDesc('id')
            ->get();

        return view('vaccinations.index', [
            'animal' => $animal,
            'vaccinations' => $vaccinations,
            'canManage' => $this->canManage($request->user()),
        ]);
    }

    /** US-26 : enregistrer une vaccination. */
    public function store(StoreVaccinationRequest $request, Animal $animal): RedirectResponse
    {
        $data = $request->validated();

        // Le vétérinaire qui a vacciné est celui qui est connecté.
        $data['veterinarian_id'] = $request->user()->id;

        $vaccination = $animal->vaccinations()->create($data);

        return redirect()
            ->route('vaccinations.index', $animal)
            ->with('status', "Le vaccin « {$vaccination->vaccine_name} » a été ajouté au carnet de {$animal->name}.");
    }

    /** Retirer une ligne saisie par erreur (US-26). */
    public function destroy(Request $request, Vaccination $vaccination): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403, 'Seul un vétérinaire peut modifier le carnet de vaccination.');
        }

        $animal = $vaccination->animal;
        $name = $vaccination->vaccine_name;

        $vaccination->delete();

        return redirect()
            ->route('vaccinations.index', $animal)
            ->with('status', "Le vaccin « {$name} » a été retiré du carnet.");
    }

    /** Epic 8 : le carnet se remplit côté cabinet, jamais côté propriétaire. */
    private function canManage(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->isVeterinarian() || $user->isAdmin();
    }
}
