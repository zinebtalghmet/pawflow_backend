<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Compte rendu de consultation (US-23 observations, US-24 diagnostic,
 * US-25 traitement).
 *
 * Sert aussi bien à la création qu'à la correction d'un compte rendu.
 * animal_id, appointment_id et veterinarian_id ne sont jamais acceptés depuis
 * le formulaire : ils viennent du rendez-vous et de l'utilisateur authentifié.
 */
class StoreMedicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        // Epic 7 : seul le vétérinaire rédige le dossier médical.
        return $user !== null && ($user->isVeterinarian() || $user->isAdmin());
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'consultation_date' => ['required', 'date', 'before_or_equal:today'],
            // US-23 : le compte rendu existe d'abord pour les observations.
            'observations' => ['required', 'string', 'min:3', 'max:5000'],
            'diagnosis' => ['nullable', 'string', 'max:5000'],   // US-24
            'treatment' => ['nullable', 'string', 'max:5000'],   // US-25
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'consultation_date' => 'date de consultation',
            'observations' => 'observations',
            'diagnosis' => 'diagnostic',
            'treatment' => 'traitement',
            'notes' => 'notes',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'observations.required' => 'Merci de saisir vos observations : elles constituent le suivi médical de l\'animal.',
            'consultation_date.before_or_equal' => 'Une consultation ne peut pas être datée dans le futur.',
        ];
    }
}
