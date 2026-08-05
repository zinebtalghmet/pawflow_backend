<?php

namespace App\Ai\Agents;

use App\Enums\Priority;
use App\Models\Appointment;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * Analyse le motif d'une demande de rendez-vous (Epic 4, §6).
 *
 * L'agent ne décide pas : il propose une priorité que le vétérinaire peut
 * corriger (US-17, §7). Sa sortie est contrainte par un schéma JSON pour être
 * exploitable sans parsing fragile.
 */
class TriageAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    public function instructions(): Stringable|string
    {
        $levels = collect(Priority::cases())
            ->map(fn (Priority $p) => "- {$p->value} : {$p->label()}")
            ->implode("\n");

        return <<<PROMPT
        Tu es un assistant de triage vétérinaire. Tu analyses le motif de consultation
        rédigé par le propriétaire d'un animal et tu proposes un niveau de priorité.

        Tu ne poses jamais de diagnostic et tu ne prescris aucun traitement : ton rôle
        est uniquement d'aider le cabinet à ordonner ses rendez-vous. La décision
        finale appartient toujours au vétérinaire.

        Niveaux de priorité disponibles :
        {$levels}

        Règles :
        - "emergency" : pronostic vital engagé (hémorragie, convulsions, détresse
          respiratoire, ingestion de toxique, coup de chaleur, mise bas difficile,
          ballonnement, traumatisme grave). Doit être vu le jour même.
        - "priority" : souffrance nette ou état qui se dégrade sans urgence vitale
          (anorexie de plus de 24h, boiterie douloureuse, vomissements répétés,
          plaie infectée). Doit être vu sous 48h.
        - "routine" : vaccination, contrôle, suivi, question sans signe inquiétant.

        Consignes de rédaction :
        - Réponds toujours en français.
        - "symptoms" : les symptômes explicitement décrits, en termes courts.
        - "red_flags" : uniquement les signes réellement alarmants présents dans le
          texte. Tableau vide s'il n'y en a aucun.
        - "justification" : deux phrases maximum, compréhensibles par le propriétaire.
        - En cas de doute entre deux niveaux, retiens le plus prudent.
        PROMPT;
    }

    public function messages(): iterable
    {
        return [];
    }

    /**
     * Schéma de la sortie structurée (§5 : symptômes, durée, état, priorité,
     * justification, drapeaux rouges).
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'symptoms' => $schema->array()
                ->items($schema->string())
                ->description('Symptômes extraits du motif, en termes courts.')
                ->required(),

            'symptom_duration' => $schema->string()
                ->description('Durée rapportée des symptômes, ou "non précisée".')
                ->required(),

            'general_condition' => $schema->string()
                ->description("État général de l'animal tel qu'il est décrit.")
                ->required(),

            'severity_score' => $schema->integer()
                ->min(0)
                ->max(100)
                ->description('Gravité estimée : 0 = anodin, 100 = urgence vitale.')
                ->required(),

            'suggested_priority' => $schema->string()
                ->enum(array_column(Priority::cases(), 'value'))
                ->description('Niveau de priorité proposé.')
                ->required(),

            'justification' => $schema->string()
                ->description('Explication courte du niveau retenu, en français.')
                ->required(),

            'red_flags' => $schema->array()
                ->items($schema->string())
                ->description('Signes alarmants présents. Tableau vide si aucun.')
                ->required(),
        ];
    }

    /**
     * Construit le texte soumis à l'analyse à partir de la demande.
     */
    public static function promptFor(Appointment $appointment): string
    {
        $animal = $appointment->animal;

        $age = $animal->age !== null ? "{$animal->age} ans" : 'âge inconnu';
        $weight = $animal->weight !== null ? "{$animal->weight} kg" : 'poids inconnu';
        $breed = $animal->breed ?: 'race non précisée';

        return <<<TEXT
        Animal : {$animal->species} ({$breed}), {$age}, {$weight}.
        Motif rapporté par le propriétaire : "{$appointment->reason}"
        TEXT;
    }
}
