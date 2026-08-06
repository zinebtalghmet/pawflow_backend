<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\Priority;
use App\Models\Appointment;
use App\Models\Vaccination;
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

        return $user->isVeterinarian() || $user->isAdmin()
            ? $this->veterinarianDashboard($request)
            : $this->ownerDashboard($request);
    }

    /**
     * US-31 : rendez-vous du jour, urgences et rappels de vaccination.
     */
    private function veterinarianDashboard(Request $request): View
    {
        $user = $request->user();
        $today = now()->toDateString();

        // L'admin supervise tout le cabinet ; un vétérinaire ne voit que ses
        // propres rendez-vous.
        $scoped = fn () => $user->isAdmin()
            ? Appointment::query()
            : Appointment::query()->where('veterinarian_id', $user->id);

        return view('dashboard.veterinarian', [
            'todayAppointments' => $scoped()
                ->scheduled()
                ->whereDate('scheduled_date', $today)
                ->with(['animal.user', 'triageAssessment'])
                ->orderBy('scheduled_time')
                ->get(),

            'emergencies' => $scoped()
                ->emergencies()
                ->whereIn('status', [AppointmentStatus::SlotProposed, AppointmentStatus::Confirmed])
                ->with(['animal.user', 'triageAssessment'])
                ->orderBy('scheduled_date')
                ->orderBy('scheduled_time')
                ->limit(5)
                ->get(),

            // Demandes analysées mais sans créneau, ou analyse encore en cours.
            'awaitingCount' => $scoped()->awaitingAnalysis()->count(),

            'weekCount' => $scoped()
                ->scheduled()
                ->whereBetween('scheduled_date', [
                    now()->startOfWeek()->toDateString(),
                    now()->endOfWeek()->toDateString(),
                ])
                ->count(),

            // US-27 : rappels échus non encore envoyés.
            'dueReminders' => Vaccination::dueForReminder()
                ->with('animal.user')
                ->orderBy('reminder_date')
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * US-32 : prochains rendez-vous et suivi des animaux.
     */
    private function ownerDashboard(Request $request): View
    {
        $user = $request->user();

        $animalIds = $user->animals()->pluck('id');

        return view('dashboard.owner', [
            'animals' => $user->animals()
                ->withCount('appointments')
                ->orderBy('name')
                ->get(),

            'upcomingAppointments' => Appointment::whereIn('animal_id', $animalIds)
                ->whereIn('status', [AppointmentStatus::SlotProposed, AppointmentStatus::Confirmed])
                ->whereDate('scheduled_date', '>=', now()->toDateString())
                ->with(['animal', 'veterinarian'])
                ->orderBy('scheduled_date')
                ->orderBy('scheduled_time')
                ->get(),

            // US-11 : demandes dont l'analyse n'a pas encore abouti.
            'pendingAppointments' => Appointment::whereIn('animal_id', $animalIds)
                ->awaitingAnalysis()
                ->with('animal', 'triageAssessment')
                ->latest()
                ->get(),

            // US-30 : rappels de vaccination à venir pour ses animaux.
            'upcomingVaccinations' => Vaccination::whereIn('animal_id', $animalIds)
                ->whereNotNull('reminder_date')
                ->whereDate('reminder_date', '<=', now()->addMonth()->toDateString())
                ->with('animal')
                ->orderBy('reminder_date')
                ->limit(5)
                ->get(),

            'emergencyPriority' => Priority::Emergency,
        ]);
    }
}
