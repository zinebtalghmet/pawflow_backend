<?php

namespace Database\Factories;

use App\Enums\Priority;
use App\Models\Appointment;
use App\Models\TriageAssessment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TriageAssessment>
 */
class TriageAssessmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'appointment_id' => Appointment::factory(),
            'status' => TriageAssessment::STATUS_COMPLETED,
            'symptoms' => fake()->randomElements(
                ['boiterie', 'anorexie', 'vomissements', 'léthargie', 'toux', 'fièvre'],
                fake()->numberBetween(1, 3)
            ),
            'red_flags' => [],
            'symptom_duration' => fake()->randomElement(['quelques heures', '2 jours', '1 semaine']),
            'general_condition' => fake()->randomElement(['stable', 'affaibli', 'alerte']),
            'severity_score' => fake()->numberBetween(5, 60),
            'suggested_priority' => Priority::Routine,
            'justification' => fake()->sentence(12),
            'ai_model' => 'claude-sonnet-5',
            'analyzed_at' => now(),
        ];
    }

    /** Analyse encore en file d'attente (US-11). */
    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => TriageAssessment::STATUS_PENDING,
            'symptoms' => null,
            'red_flags' => null,
            'severity_score' => null,
            'suggested_priority' => null,
            'justification' => null,
            'ai_model' => null,
            'analyzed_at' => null,
        ]);
    }

    public function failed(string $message = "Le service d'analyse est indisponible."): static
    {
        return $this->pending()->state(fn () => [
            'status' => TriageAssessment::STATUS_FAILED,
            'error_message' => $message,
        ]);
    }

    /** Cas critique avec drapeaux rouges (§5). */
    public function emergency(): static
    {
        return $this->state(fn () => [
            'symptoms' => ['vomissements sanglants', 'abattement sévère'],
            'red_flags' => ['présence de sang', 'refus total de s\'alimenter'],
            'severity_score' => 92,
            'suggested_priority' => Priority::Emergency,
            'justification' => 'Signes digestifs hémorragiques nécessitant une prise en charge immédiate.',
        ]);
    }

    public function priority(): static
    {
        return $this->state(fn () => [
            'severity_score' => 68,
            'suggested_priority' => Priority::Priority,
        ]);
    }
}
