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
 * Le vétérinaire alimente le carnet, le propriétaire le consulte en lecture
 * seule. Le rappel automatique est porté par la commande planifiée
 * vaccinations:send-reminders, pas par ce contrôleur : ici on ne fait que
 * renseigner la date de rappel qui l'alimente.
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

        return view('vaccinations.index', [
            'animal' => $animal,
            'vaccinations' => $animal->vaccinations()
                ->with('veterinarian')
                ->orderByDesc('vaccination_date')
                ->orderByDesc('id')
                ->get(),
            'canManage' => $this->canManage($request->user()),
        ]);
    }

    /** US-26 : enregistrer une vaccination. */
    public function store(StoreVaccinationRequest $request, Animal $animal): RedirectResponse
    {
        // Le vétérinaire est celui qui a injecté : il vient de la session.
        $vaccination = $animal->vaccinations()->create($request->validated() + [
            'veterinarian_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('vaccinations.index', $animal)
            ->with('status', "Le vaccin « {$vaccination->vaccine_name} » a été ajouté au carnet de {$animal->name}.");
    }

    /** Retirer une ligne saisie par erreur (US-26). */
    public function destroy(Request $request, Vaccination $vaccination): RedirectResponse
    {
        abort_unless(
            $this->canManage($request->user()),
            403,
            'Seul un vétérinaire peut modifier le carnet de vaccination.'
        );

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
        return $user !== null && ($user->isVeterinarian() || $user->isAdmin());
    }
}
