<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAnimalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('animal')) ?? false;
    }

    public function rules(): array
    {
        return [
            // Le formulaire d'édition renvoie toujours la fiche complète :
            // le nom et l'espèce ne peuvent pas être vidés (US-07).
            'name' => ['required', 'string', 'max:255'],
            'species' => ['required', 'string', 'max:255'],
            'breed' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'in:male,female'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'species' => 'espèce',
            'breed' => 'race',
            'gender' => 'sexe',
            'birth_date' => 'date de naissance',
            'weight' => 'poids',
        ];
    }
}
