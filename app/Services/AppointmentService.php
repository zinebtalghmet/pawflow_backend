<?php

namespace App\Services;

use App\Models\Appointment;
use Illuminate\Database\Eloquent\Collection;

class AppointmentService
{
    public function getAll(): Collection
    {
        return Appointment::with(['animal', 'veterinarian', 'triageAssessment', 'medicalRecord'])->get();
    }

    public function getById(int $id): Appointment
    {
        return Appointment::with(['animal', 'veterinarian', 'triageAssessment', 'medicalRecord'])->findOrFail($id);
    }

    public function getByAnimal(int $animalId): Collection
    {
        return Appointment::where('animal_id', $animalId)
            ->with(['veterinarian', 'triageAssessment', 'medicalRecord'])
            ->get();
    }

    public function getByVeterinarian(int $veterinarianId): Collection
    {
        return Appointment::where('veterinarian_id', $veterinarianId)
            ->with(['animal', 'triageAssessment', 'medicalRecord'])
            ->get();
    }

    public function create(array $data): Appointment
    {
        return Appointment::create($data);
    }

    public function update(int $id, array $data): Appointment
    {
        $appointment = $this->getById($id);
        $appointment->update($data);

        return $appointment;
    }

    public function delete(int $id): bool
    {
        $appointment = $this->getById($id);

        return $appointment->delete();
    }
}
