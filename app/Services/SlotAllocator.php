<?php

namespace App\Services;

use App\Enums\DayOfWeek;
use App\Enums\Priority;
use App\Models\Appointment;
use App\Models\Availability;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Attribution automatique d'un créneau (US-12, §5).
 *
 * Le propriétaire ne choisit ni vétérinaire ni horaire : le créneau est calculé
 * à partir des disponibilités du cabinet (US-18) et du niveau de priorité issu
 * de l'analyse IA (US-15).
 *
 * Délais imposés par le cahier des charges (§5) :
 *  - routine     : prochain créneau libre, sans limite de date ;
 *  - prioritaire : sous 48h ;
 *  - urgence     : le jour même.
 *
 * Le service ne persiste rien : il renvoie les attributs à écrire sur le
 * rendez-vous, ce qui le rend testable et réutilisable lors d'un déplacement
 * de rendez-vous (US-22).
 */
class SlotAllocator
{
    /** Horizon maximum exploré pour une routine, en jours. */
    public const HORIZON_DAYS = 60;

    /** On ne propose jamais un créneau qui commence dans l'instant. */
    public const LEAD_TIME_MINUTES = 15;

    /** Durée retenue quand aucune disponibilité ne la précise. */
    public const DEFAULT_DURATION = 30;

    /**
     * Calcule le créneau à proposer, ou null si le cabinet n'a rien à offrir.
     *
     * @return array{veterinarian_id: int, scheduled_date: string, scheduled_time: string, duration: int}|null
     */
    public function allocate(Appointment $appointment, ?Priority $priority = null): ?array
    {
        $priority ??= $appointment->priority ?? Priority::Routine;

        // now() (et non CarbonImmutable::now()) pour rester sensible au gel du
        // temps dans les tests.
        $now = now()->toImmutable();
        $earliest = $now->addMinutes(self::LEAD_TIME_MINUTES);

        if ($priority === Priority::Emergency) {
            return $this->allocateEmergency($appointment, $now, $earliest);
        }

        $delay = $priority->maxDelayInHours();
        $deadline = $delay !== null ? $now->addHours($delay) : $now->addDays(self::HORIZON_DAYS);

        // La préférence de date du propriétaire n'est qu'un souhait : elle est
        // honorée si, et seulement si, elle tient dans le délai de la priorité.
        $preferred = $this->preferredStart($appointment, $now, $deadline);

        if ($preferred !== null) {
            $slot = $this->firstFreeSlot($appointment, $preferred, $deadline, $earliest);

            if ($slot !== null) {
                return $slot;
            }
        }

        $slot = $this->firstFreeSlot($appointment, $now, $deadline, $earliest);

        if ($slot !== null) {
            return $slot;
        }

        // Le délai n'a pas pu être tenu (planning saturé) : plutôt que d'abandonner
        // la demande, on retient le premier créneau libre au-delà. Le vétérinaire
        // reste libre de le déplacer (US-22).
        return $this->firstFreeSlot($appointment, $deadline, $now->addDays(self::HORIZON_DAYS), $earliest);
    }

    /**
     * §5 : une urgence doit être vue le jour même.
     *
     * Choix assumé — si aucun créneau du jour n'est libre, l'urgence est tout de
     * même placée aujourd'hui, en surbooking, sur le vétérinaire le moins chargé.
     * Repousser au lendemain contredirait la règle métier, alors qu'un
     * dépassement d'horaire reste arbitrable par le cabinet (US-21, US-22).
     *
     * @return array{veterinarian_id: int, scheduled_date: string, scheduled_time: string, duration: int}|null
     */
    private function allocateEmergency(Appointment $appointment, CarbonImmutable $now, CarbonImmutable $earliest): ?array
    {
        $endOfDay = $now->endOfDay();

        $slot = $this->firstFreeSlot($appointment, $now, $endOfDay, $earliest);

        if ($slot !== null) {
            return $slot;
        }

        // 1er repli : les créneaux du jour, occupation ignorée (surbooking).
        $slot = $this->firstFreeSlot($appointment, $now, $endOfDay, $earliest, ignoreTaken: true);

        if ($slot !== null) {
            return $slot;
        }

        // 2e repli : jour de fermeture, aucun horaire n'existe aujourd'hui. On
        // rattache quand même l'urgence au vétérinaire le moins chargé.
        $veterinarian = $this->leastBusyVeterinarian($now);

        if ($veterinarian === null) {
            return null;
        }

        $time = $earliest->ceilMinutes(15);

        // Très tard le soir, l'arrondi basculerait sur le lendemain.
        if (! $time->isSameDay($now)) {
            $time = $now;
        }

        return [
            'veterinarian_id' => $veterinarian,
            'scheduled_date' => $now->toDateString(),
            'scheduled_time' => $time->format('H:i'),
            'duration' => self::DEFAULT_DURATION,
        ];
    }

    /**
     * Premier créneau disponible dans la fenêtre [$from, $until].
     *
     * @return array{veterinarian_id: int, scheduled_date: string, scheduled_time: string, duration: int}|null
     */
    private function firstFreeSlot(
        Appointment $appointment,
        CarbonImmutable $from,
        CarbonImmutable $until,
        CarbonImmutable $earliest,
        bool $ignoreTaken = false,
    ): ?array {
        if ($until->lessThan($from)) {
            return null;
        }

        $day = $from->startOfDay();
        $lastDay = $until->startOfDay();

        while ($day->lessThanOrEqualTo($lastDay)) {
            foreach ($this->candidatesForDay($day, $appointment, $ignoreTaken) as $candidate) {
                $at = $day->addMinutes($candidate['minutes']);

                if ($at->lessThan($earliest) || $at->lessThan($from)) {
                    continue;
                }

                // Les candidats sont triés par heure croissante : au-delà de la
                // borne, plus rien ne peut convenir.
                if ($at->greaterThan($until)) {
                    return null;
                }

                return [
                    'veterinarian_id' => $candidate['veterinarian_id'],
                    'scheduled_date' => $day->toDateString(),
                    'scheduled_time' => $candidate['time'],
                    'duration' => $candidate['duration'],
                ];
            }

            $day = $day->addDay();
        }

        return null;
    }

    /**
     * Créneaux théoriques d'une journée, tous vétérinaires confondus.
     *
     * Tri : heure croissante d'abord (le patient passe au plus tôt), puis charge
     * du vétérinaire (répartition), puis identifiant (résultat déterministe).
     *
     * @return list<array{veterinarian_id: int, minutes: int, time: string, duration: int, load: int}>
     */
    private function candidatesForDay(CarbonImmutable $day, Appointment $appointment, bool $ignoreTaken): array
    {
        $availabilities = Availability::query()
            ->active()
            ->onDay($this->dayOfWeek($day))
            ->orderBy('start_time')
            ->get();

        if ($availabilities->isEmpty()) {
            return [];
        }

        $busy = $this->busySlots(
            $availabilities->pluck('veterinarian_id')->unique()->all(),
            $day,
            $appointment,
        );

        $candidates = [];

        foreach ($availabilities as $availability) {
            $veterinarianId = (int) $availability->veterinarian_id;
            $duration = max(1, (int) $availability->consultation_duration ?: self::DEFAULT_DURATION);
            $start = $this->minutes($availability->start_time);
            $end = $this->minutes($availability->end_time);

            for ($minutes = $start; $minutes + $duration <= $end; $minutes += $duration) {
                if (! $ignoreTaken && $this->overlaps($busy[$veterinarianId] ?? [], $minutes, $minutes + $duration)) {
                    continue;
                }

                $candidates[] = [
                    'veterinarian_id' => $veterinarianId,
                    'minutes' => $minutes,
                    'time' => sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60),
                    'duration' => $duration,
                    'load' => count($busy[$veterinarianId] ?? []),
                ];
            }
        }

        usort($candidates, fn (array $a, array $b): int => [$a['minutes'], $a['load'], $a['veterinarian_id']]
            <=> [$b['minutes'], $b['load'], $b['veterinarian_id']]);

        return $candidates;
    }

    /**
     * Plages déjà occupées le jour donné, par vétérinaire.
     *
     * Seuls les rendez-vous qui occupent réellement une place comptent : une
     * annulation (US-14) libère mécaniquement le créneau.
     *
     * @param  list<int>  $veterinarianIds
     * @return array<int, list<array{int, int}>>
     */
    private function busySlots(array $veterinarianIds, CarbonImmutable $day, Appointment $appointment): array
    {
        if ($veterinarianIds === []) {
            return [];
        }

        $rows = Appointment::query()
            ->scheduled()
            ->whereIn('veterinarian_id', $veterinarianIds)
            ->whereDate('scheduled_date', $day->toDateString())
            ->when($appointment->exists, fn ($query) => $query->whereKeyNot($appointment->getKey()))
            ->get(['id', 'veterinarian_id', 'scheduled_time', 'duration']);

        $busy = [];

        foreach ($rows as $row) {
            if (blank($row->scheduled_time)) {
                continue;
            }

            $start = $this->minutes($row->scheduled_time);
            $duration = max(1, (int) $row->duration ?: self::DEFAULT_DURATION);

            $busy[(int) $row->veterinarian_id][] = [$start, $start + $duration];
        }

        return $busy;
    }

    /**
     * @param  list<array{int, int}>  $ranges
     */
    private function overlaps(array $ranges, int $start, int $end): bool
    {
        foreach ($ranges as [$busyStart, $busyEnd]) {
            if ($start < $busyEnd && $end > $busyStart) {
                return true;
            }
        }

        return false;
    }

    /**
     * Date de départ de la recherche quand le propriétaire a exprimé un souhait.
     */
    private function preferredStart(Appointment $appointment, CarbonImmutable $now, CarbonImmutable $deadline): ?CarbonImmutable
    {
        if ($appointment->preferred_date === null) {
            return null;
        }

        $preferred = CarbonImmutable::parse($appointment->preferred_date)->startOfDay();

        if ($preferred->lessThanOrEqualTo($now->startOfDay()) || $preferred->greaterThan($deadline)) {
            return null;
        }

        return $preferred;
    }

    /** Vétérinaire ayant le moins de rendez-vous ce jour-là. */
    private function leastBusyVeterinarian(CarbonImmutable $day): ?int
    {
        $veterinarian = User::query()
            ->veterinarians()
            ->withCount([
                'appointments' => fn ($query) => $query->scheduled()->onDate($day->toDateString()),
            ])
            ->orderBy('appointments_count')
            ->orderBy('id')
            ->first();

        return $veterinarian?->id;
    }

    private function dayOfWeek(CarbonImmutable $day): DayOfWeek
    {
        // format('l') renvoie toujours le nom anglais, indépendamment de la locale.
        return DayOfWeek::from(strtolower($day->format('l')));
    }

    /** Convertit « 09:00 » ou « 09:00:00 » en minutes depuis minuit. */
    private function minutes(?string $time): int
    {
        if (blank($time)) {
            return 0;
        }

        $parts = array_map('intval', explode(':', $time));

        return ($parts[0] ?? 0) * 60 + ($parts[1] ?? 0);
    }
}
