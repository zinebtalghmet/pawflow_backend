<?php

namespace App\Http\Requests;

use App\Models\Animal;
use Illuminate\Foundation\Http\FormRequest;

class StoreAnimalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Animal::class) ?? false;
    }

    public function rules(): array
    {
        return [
            // user_id n'est pas accepté depuis le formulaire : le propriétaire
            // est toujours l'utilisateur authentifié (§7).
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
