<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAnimalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|string|max:255',
            'gender' => 'sometimes|in:male,female',
            'birth_date' => 'sometimes|date|before:today',
            'weight' => 'sometimes|numeric|min:0|max:999.99',
            'notes' => 'nullable|string',
            'species' => 'sometimes|string|max:255',
        ];
    }
}
