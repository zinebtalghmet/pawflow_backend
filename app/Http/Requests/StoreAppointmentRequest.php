<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Demande de rendez-vous (US-10).
 *
 * Le propriétaire ne choisit ni le vétérinaire ni le créneau : ceux-ci sont
 * attribués après l'analyse IA (US-12). Il ne fournit que l'animal, le motif
 * et éventuellement une préférence de date.
 */
class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Appointment::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'animal_id' => [
                'required',
                // L'animal doit appartenir au demandeur (§7).
                Rule::exists('animals', 'id')->where('user_id', $this->user()?->id),
            ],
            // Le motif alimente l'analyse IA : il ne peut pas être vide.
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function attributes(): array
    {
        return [
            'animal_id' => 'animal',
            'reason' => 'motif de consultation',
            'preferred_date' => 'date souhaitée',
        ];
    }

    public function messages(): array
    {
        return [
            'animal_id.exists' => 'Cet animal ne fait pas partie de vos animaux.',
            'reason.min' => 'Merci de décrire le problème en quelques mots (10 caractères minimum).',
        ];
    }
}
