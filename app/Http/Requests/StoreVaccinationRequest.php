<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Ligne du carnet de vaccination (US-26).
 *
 * L'animal vient de l'URL et le vétérinaire de la session : ni animal_id ni
 * veterinarian_id ne sont acceptés depuis le formulaire. La date de rappel
 * alimente le job quotidien (US-27) : elle doit rester postérieure à
 * l'injection, sans quoi le rappel partirait immédiatement.
 */
class StoreVaccinationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        // Epic 8 : le propriétaire consulte le carnet, le vétérinaire l'alimente.
        return $user !== null && ($user->isVeterinarian() || $user->isAdmin());
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'vaccine_name' => ['required', 'string', 'max:255'],
            'vaccination_date' => ['required', 'date', 'before_or_equal:today'],
            'reminder_date' => ['nullable', 'date', 'after:vaccination_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'vaccine_name' => 'nom du vaccin',
            'vaccination_date' => 'date de vaccination',
            'reminder_date' => 'date de rappel',
            'notes' => 'notes',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'vaccination_date.before_or_equal' => 'Une vaccination ne peut pas être enregistrée dans le futur.',
            'reminder_date.after' => 'Le rappel doit être postérieur à la date de vaccination.',
        ];
    }
}
