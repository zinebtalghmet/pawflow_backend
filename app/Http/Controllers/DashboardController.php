<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\Priority;
use App\Models\Appointment;
use App\Models\User;
use App\Models\Vaccination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Epic 10 — Tableau de bord (US-31 vétérinaire, US-32 propriétaire).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->isVeterinarian() || $user->isAdmin()) {
            return $this->veterinarianDashboard($request);
        }

        return $this->ownerDashboard($request);
    }

    /** US-31 : rendez-vous du jour, urgences et rappels de vaccination. */
    private function veterinarianDashboard(Request $request): View
    {
        $user = $request->user();
        $today = now()->toDateString();

        // Les rendez-vous du jour, du plus tôt au plus tard.
        $todayAppointments = $this->appointmentsOf($user)
            ->scheduled()
            ->whereDate('scheduled_date', $today)
            ->with(['animal.user', 'triageAssessment'])
            ->orderBy('scheduled_time')
            ->get();

        // Les 5 prochaines urgences qui ont déjà un créneau.
        $emergencies = $this->appointmentsOf($user)
            ->emergencies()
            ->whereIn('status', [AppointmentStatus::SlotProposed, AppointmentStatus::Confirmed])
            ->with(['animal.user', 'triageAssessment'])
            ->orderBy('scheduled_date')
            ->orderBy('scheduled_time')
            ->take(5)
            ->get();

        // Demandes analysées mais sans créneau, ou analyse encore en cours.
        $awaitingCount = $this->appointmentsOf($user)->awaitingAnalysis()->count();

        $weekCount = $this->appointmentsOf($user)
            ->scheduled()
            ->whereDate('scheduled_date', '>=', now()->startOfWeek()->toDateString())
            ->whereDate('scheduled_date', '<=', now()->endOfWeek()->toDateString())
            ->count();

        // US-27 : les 5 premiers rappels de vaccin échus, pas encore envoyés.
        $dueReminders = Vaccination::dueForReminder()
            ->with('animal.user')
            ->orderBy('reminder_date')
            ->take(5)
            ->get();

        return view('dashboard.veterinarian', [
            'todayAppointments' => $todayAppointments,
            'emergencies' => $emergencies,
            'awaitingCount' => $awaitingCount,
            'weekCount' => $weekCount,
            'dueReminders' => $dueReminders,
        ]);
    }

    /** US-32 : prochains rendez-vous et suivi des animaux. */
    private function ownerDashboard(Request $request): View
    {
        $user = $request->user();

        // La liste des identifiants de ses animaux, réutilisée dans les requêtes.
        $animalIds = $user->animals()->pluck('id');

        $animals = $user->animals()
            ->withCount('appointments')
            ->orderBy('name')
            ->get();

        $upcomingAppointments = Appointment::query()
            ->whereIn('animal_id', $animalIds)
            ->whereIn('status', [AppointmentStatus::SlotProposed, AppointmentStatus::Confirmed])
            ->whereDate('scheduled_date', '>=', now()->toDateString())
            ->with(['animal', 'veterinarian'])
            ->orderBy('scheduled_date')
            ->orderBy('scheduled_time')
            ->get();

        // US-11 : demandes dont l'analyse n'a pas encore abouti.
        $pendingAppointments = Appointment::query()
            ->whereIn('animal_id', $animalIds)
            ->awaitingAnalysis()
            ->with(['animal', 'triageAssessment'])
            ->latest()
            ->get();

        // US-30 : les 5 prochains rappels de vaccin (dans le mois qui vient).
        $upcomingVaccinations = Vaccination::query()
            ->whereIn('animal_id', $animalIds)
            ->whereNotNull('reminder_date')
            ->whereDate('reminder_date', '<=', now()->addMonth()->toDateString())
            ->with('animal')
            ->orderBy('reminder_date')
            ->take(5)
            ->get();

        return view('dashboard.owner', [
            'animals' => $animals,
            'upcomingAppointments' => $upcomingAppointments,
            'pendingAppointments' => $pendingAppointments,
            'upcomingVaccinations' => $upcomingVaccinations,
            'emergencyPriority' => Priority::Emergency,
        ]);
    }

    /**
     * Le début de requête utilisé par le tableau de bord vétérinaire.
     *
     * L'admin supervise tout le cabinet ; un vétérinaire ne voit que ses
     * propres rendez-vous. La méthode renvoie une nouvelle requête à chaque
     * appel, pour que les filtres d'un bloc ne débordent pas sur le suivant.
     */
    private function appointmentsOf(User $user): Builder
    {
        $query = Appointment::query();

        if (! $user->isAdmin()) {
            $query->where('veterinarian_id', $user->id);
        }

        return $query;
    }
}
