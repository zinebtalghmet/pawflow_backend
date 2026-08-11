<?php

namespace App\Http\Controllers;

use App\Enums\DayOfWeek;
use App\Http\Requests\StoreAvailabilityRequest;
use App\Http\Requests\UpdateAvailabilityRequest;
use App\Models\Availability;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Epic 5 — Gestion des disponibilités (US-18, US-19).
 *
 * Un vétérinaire déclare, pour chaque jour de la semaine, les heures pendant
 * lesquelles il consulte et la durée d'un créneau. Ces horaires servent ensuite
 * à calculer les créneaux libres du planning (§5).
 *
 * Accès : vétérinaire ou administrateur uniquement, d'où le contrôle en tête de
 * chaque action.
 */
class AvailabilityController extends Controller
{
    /** US-18 / US-19 : vue d'ensemble de la semaine type. */
    public function index(Request $request): View
    {
        $user = $this->authorizeVeterinarian($request);

        $query = Availability::query()->with('veterinarian');

        // Un vétérinaire ne voit que ses horaires, l'admin voit ceux de tous.
        if (! $user->isAdmin()) {
            $query->forVeterinarian($user->id);
        }

        $availabilities = $query->orderBy('start_time')->get();

        // On range les horaires par jour, et on compte au passage ceux qui sont
        // actifs ainsi que le nombre total de créneaux de la semaine.
        $availabilitiesByDay = [];
        $activeCount = 0;
        $weeklySlots = 0;

        foreach ($availabilities as $availability) {
            $day = $availability->day_of_week->value;
            $availabilitiesByDay[$day][] = $availability;

            if ($availability->is_active) {
                $activeCount = $activeCount + 1;
                $weeklySlots = $weeklySlots + $availability->slotCount();
            }
        }

        return view('availabilities.index', [
            'days' => DayOfWeek::cases(),
            'availabilitiesByDay' => $availabilitiesByDay,
            'isAdmin' => $user->isAdmin(),
            'activeCount' => $activeCount,
            'weeklySlots' => $weeklySlots,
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
        $data = $request->validated();

        // Pour un vétérinaire, l'horaire est toujours rattaché à son propre
        // compte : le formulaire ne peut pas désigner quelqu'un d'autre.
        $data['veterinarian_id'] = $request->veterinarianId();

        $availability = Availability::create($data);

        $day = $availability->day_of_week->label();
        $slots = $availability->slotCount();
        $duration = $availability->consultation_duration;

        return redirect()
            ->route('availabilities.index')
            ->with('status', "Disponibilité du {$day} enregistrée ({$slots} créneaux de {$duration} minutes).");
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

        if ($user === null) {
            abort(403);
        }

        if (! $user->isVeterinarian() && ! $user->isAdmin()) {
            abort(403);
        }

        return $user;
    }

    /** Un vétérinaire ne gère que ses propres horaires. */
    private function authorizeManage(Request $request, Availability $availability): User
    {
        $user = $this->authorizeVeterinarian($request);

        if (! $user->isAdmin() && $availability->veterinarian_id !== $user->id) {
            abort(403);
        }

        return $user;
    }

    /** Liste proposée à l'administrateur, qui saisit pour un vétérinaire. */
    private function selectableVeterinarians(User $user): Collection
    {
        if (! $user->isAdmin()) {
            return new Collection;
        }

        return User::query()
            ->veterinarians()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }
}
