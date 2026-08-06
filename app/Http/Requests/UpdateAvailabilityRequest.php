<?php

namespace App\Http\Requests;

use App\Models\Availability;

/**
 * US-19 — Modifier un horaire existant.
 *
 * Mêmes règles que la création (chevauchement, bornes horaires), à deux
 * différences près : l'horaire en cours d'édition est exclu de la recherche de
 * chevauchement, et le vétérinaire propriétaire de la ligne ne change jamais.
 */
class UpdateAvailabilityRequest extends StoreAvailabilityRequest
{
    /** Un vétérinaire ne modifie que ses propres horaires ; l'admin, tous. */
    public function authorize(): bool
    {
        if (! parent::authorize()) {
            return false;
        }

        $availability = $this->availability();

        return $availability !== null
            && ($this->user()->isAdmin() || $availability->veterinarian_id === $this->user()->id);
    }

    public function rules(): array
    {
        // Le rattachement au vétérinaire n'est pas modifiable après coup.
        return array_diff_key(parent::rules(), ['veterinarian_id' => null]);
    }

    public function veterinarianId(): int
    {
        return (int) $this->availability()->veterinarian_id;
    }

    protected function ignoredId(): ?int
    {
        return $this->availability()?->id;
    }

    private function availability(): ?Availability
    {
        $availability = $this->route('availability');

        return $availability instanceof Availability ? $availability : null;
    }
}
