<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreAppointmentRequest;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index(): JsonResponse
    {
        $appointments = Appointment::with(['animal', 'veterinarian', 'triageAssessment', 'medicalRecord'])->get();

        return $this->success($appointments);
    }

    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $appointment = Appointment::create($request->validated());
        $appointment->load(['animal', 'veterinarian']);

        return $this->success($appointment, 'Rendez-vous créé avec succès', 201);
    }

    public function show(int $id): JsonResponse
    {
        $appointment = Appointment::with(['animal', 'veterinarian', 'triageAssessment', 'medicalRecord'])->findOrFail($id);

        return $this->success($appointment);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $appointment = Appointment::findOrFail($id);
        $appointment->update($request->only(['status', 'reason', 'duration']));
        $appointment->load(['animal', 'veterinarian', 'triageAssessment', 'medicalRecord']);

        return $this->success($appointment, 'Rendez-vous mis à jour avec succès');
    }

    public function destroy(int $id): JsonResponse
    {
        $appointment = Appointment::findOrFail($id);
        $appointment->delete();

        return $this->success(null, 'Rendez-vous supprimé avec succès');
    }
}
