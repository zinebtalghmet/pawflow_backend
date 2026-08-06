<?php

namespace App\Http\Controllers;

use App\Enums\DayOfWeek;
use App\Http\Requests\StoreAvailabilityRequest;
use App\Http\Requests\UpdateAvailabilityRequest;
use App\Models\Availability;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Epic 5 — Gestion des disponibilités (US-18, US-19).
 *
 * Un vétérinaire déclare, pour chaque jour de la semaine, la plage sur laquelle
 * il consulte et la durée d'un créneau. Ces horaires servent de base au calcul
 * des créneaux libres du planning (§5).
 *
 * Accès : vétérinaire ou administrateur uniquement. Un propriétaire n'a rien à
 * faire ici, d'où le contrôle explicite en tête de chaque action.
 */
class AvailabilityController extends Controller
{
    /** US-18 / US-19 : vue d'ensemble de la semaine type. */
    public function index(Request $request): View
    {
        $user = $this->authorizeVeterinarian($request);

        $availabilities = Availability::query()
            ->with('veterinarian')
            ->unless($user->isAdmin(), fn ($query) => $query->forVeterinarian($user->id))
            ->get()
            // Le tri se fait en PHP : « day_of_week » est une énumération dont
            // l'ordre alphabétique ne correspond pas à l'ordre de la semaine.
            ->sortBy(fn (Availability $availability) => $availability->start_time)
            ->values();

        return view('availabilities.index', [
            'days' => DayOfWeek::cases(),
            'availabilitiesByDay' => $availabilities->groupBy(
                fn (Availability $availability) => $availability->day_of_week->value
            ),
            'isAdmin' => $user->isAdmin(),
            'activeCount' => $availabilities->where('is_active', true)->count(),
            'weeklySlots' => $availabilities
                ->where('is_active', true)
                ->sum(fn (Availability $availability) => $availability->slotCount()),
        ]);
    }

    /** US-18 : formulaire de création. */
    public function create(Request $request): View
    {
        $user = $this->authorizeVeterinarian($request);

        return view('availabilities.create', [
            'days' => DayOfWeek::cases(),
            'veterinarians' => $this->selectableVeterinarians($user),
        ]);
    }

    /** US-18 : enregistrer l'horaire. */
    public function store(StoreAvailabilityRequest $request): RedirectResponse
    {
        $availability = Availability::create([
            ...$request->validated(),
            // Jamais depuis le formulaire pour un vétérinaire : c'est toujours
            // l'utilisateur authentifié qui est rattaché à l'horaire.
            'veterinarian_id' => $request->veterinarianId(),
        ]);

        return redirect()
            ->route('availabilities.index')
            ->with('status', sprintf(
                'Disponibilité du %s enregistrée (%d créneaux de %d minutes).',
                $availability->day_of_week->label(),
                $availability->slotCount(),
                $availability->consultation_duration,
            ));
    }

    /** US-19 : formulaire de modification. */
    public function edit(Request $request, Availability $availability): View
    {
        $user = $this->authorizeManage($request, $availability);

        return view('availabilities.edit', [
            'availability' => $availability,
            'days' => DayOfWeek::cases(),
            'veterinarians' => $this->selectableVeterinarians($user),
        ]);
    }

    /** US-19 : enregistrer la modification. */
    public function update(UpdateAvailabilityRequest $request, Availability $availability): RedirectResponse
    {
        $availability->update($request->validated());

        return redirect()
            ->route('availabilities.index')
            ->with('status', "Disponibilité du {$availability->day_of_week->label()} mise à jour.");
    }

    /** US-19 : retirer définitivement un horaire. */
    public function destroy(Request $request, Availability $availability): RedirectResponse
    {
        $this->authorizeManage($request, $availability);

        $day = $availability->day_of_week->label();
        $availability->delete();

        return redirect()
            ->route('availabilities.index')
            ->with('status', "Disponibilité du {$day} supprimée.");
    }

    // --- Contrôles d'accès --------------------------------------------------

    /** Les disponibilités sont réservées au vétérinaire et à l'administrateur. */
    private function authorizeVeterinarian(Request $request): User
    {
        $user = $request->user();

        abort_unless($user !== null && ($user->isVeterinarian() || $user->isAdmin()), 403);

        return $user;
    }

    /** Un vétérinaire ne gère que ses propres horaires. */
    private function authorizeManage(Request $request, Availability $availability): User
    {
        $user = $this->authorizeVeterinarian($request);

        abort_unless($user->isAdmin() || $availability->veterinarian_id === $user->id, 403);

        return $user;
    }

    /** Liste proposée à l'administrateur, qui saisit pour le compte d'un vétérinaire. */
    private function selectableVeterinarians(User $user): Collection
    {
        if (! $user->isAdmin()) {
            return collect();
        }

        return User::query()
            ->veterinarians()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }
}
