<?php

namespace App\Http\Requests;

use App\Enums\DayOfWeek;
use App\Enums\UserRole;
use App\Models\Availability;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * US-18 — Définir un horaire de consultation.
 *
 * Deux garde-fous métier au-delà du simple typage :
 *  - l'heure de fin doit suivre l'heure de début ;
 *  - deux horaires du même vétérinaire ne peuvent pas se chevaucher le même
 *    jour, sinon le calcul des créneaux libres proposerait deux fois la même
 *    plage (§5, attribution automatique).
 */
class StoreAvailabilityRequest extends FormRequest
{
    /** Écran réservé au vétérinaire (et à l'administrateur). */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isVeterinarian() || $user->isAdmin());
    }

    /**
     * Les champs <input type="time"> renvoient « 09:00 », mais une valeur
     * relue en base arrive en « 09:00:00 » : on ramène tout au format H:i.
     * La case à cocher absente vaut « actif » (valeur par défaut en base).
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'start_time' => static::normalizeTime($this->input('start_time')),
            'end_time' => static::normalizeTime($this->input('end_time')),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }

    public function rules(): array
    {
        $rules = [
            'day_of_week' => ['required', Rule::enum(DayOfWeek::class)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'consultation_duration' => ['required', 'integer', 'min:5', 'max:240'],
            'is_active' => ['boolean'],
        ];

        // Un administrateur renseigne l'horaire pour le compte d'un vétérinaire ;
        // un vétérinaire ne peut définir que les siens (voir veterinarianId()).
        if ($this->user()->isAdmin()) {
            $rules['veterinarian_id'] = [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', UserRole::Veterinarian->value),
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'required' => 'Le champ :attribute est obligatoire.',
            'day_of_week.*' => 'Le jour de la semaine sélectionné est invalide.',
            'start_time.date_format' => "L'heure de début doit être au format HH:MM.",
            'end_time.date_format' => "L'heure de fin doit être au format HH:MM.",
            'end_time.after' => "L'heure de fin doit être postérieure à l'heure de début.",
            'consultation_duration.integer' => 'La durée de consultation doit être un nombre de minutes.',
            'consultation_duration.min' => 'Une consultation dure au minimum :min minutes.',
            'consultation_duration.max' => 'Une consultation dure au maximum :max minutes.',
            'veterinarian_id.exists' => 'Le vétérinaire sélectionné est introuvable.',
        ];
    }

    public function attributes(): array
    {
        return [
            'day_of_week' => 'jour de la semaine',
            'start_time' => 'heure de début',
            'end_time' => 'heure de fin',
            'consultation_duration' => 'durée de consultation',
            'veterinarian_id' => 'vétérinaire',
        ];
    }

    /** Refus des chevauchements sur un même jour (US-18). */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            // Inutile de chercher un chevauchement si les bornes sont déjà invalides.
            if ($validator->errors()->hasAny(['day_of_week', 'start_time', 'end_time'])) {
                return;
            }

            $start = static::minutes($this->input('start_time'));
            $end = static::minutes($this->input('end_time'));

            $conflict = Availability::query()
                ->forVeterinarian($this->veterinarianId())
                ->onDay($this->input('day_of_week'))
                ->when($this->ignoredId(), fn ($query, $id) => $query->whereKeyNot($id))
                ->get()
                // Deux plages se chevauchent dès que l'une commence avant la fin
                // de l'autre et se termine après son début.
                ->first(fn (Availability $existing) => static::minutes($existing->start_time) < $end
                    && static::minutes($existing->end_time) > $start);

            if ($conflict !== null) {
                $validator->errors()->add('start_time', sprintf(
                    'Cet horaire chevauche une disponibilité déjà enregistrée ce jour-là (%s – %s).',
                    static::normalizeTime($conflict->start_time),
                    static::normalizeTime($conflict->end_time),
                ));
            }
        });
    }

    /** Le vétérinaire concerné : soi-même, ou celui choisi par l'administrateur. */
    public function veterinarianId(): int
    {
        $user = $this->user();

        if ($user->isAdmin() && $this->filled('veterinarian_id')) {
            return (int) $this->input('veterinarian_id');
        }

        return $user->id;
    }

    /** Disponibilité à exclure de la recherche de chevauchement (cas US-19). */
    protected function ignoredId(): ?int
    {
        return null;
    }

    /** « 09:00:00 » ou « 9:00 » → « 09:00 ». */
    protected static function normalizeTime(mixed $time): mixed
    {
        if (! is_string($time) || ! preg_match('/^(\d{1,2}):(\d{2})/', $time, $matches)) {
            return $time;
        }

        return sprintf('%02d:%s', (int) $matches[1], $matches[2]);
    }

    /** Minutes écoulées depuis minuit : comparaison indépendante du SGBD. */
    protected static function minutes(?string $time): int
    {
        if ($time === null || ! preg_match('/^(\d{1,2}):(\d{2})/', $time, $matches)) {
            return 0;
        }

        return ((int) $matches[1] * 60) + (int) $matches[2];
    }
}
