<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Résultat de l'analyse IA d'une demande (Epic 4, §6).
     *
     * Journal d'audit : jamais modifié par le vétérinaire. Quand celui-ci change
     * la priorité (US-17), c'est appointments.priority qui bouge — la proposition
     * de l'IA reste consultable telle quelle (US-16).
     */
    public function up(): void
    {
        Schema::create('triage_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained('appointments')->cascadeOnDelete();

            // Suivi du job asynchrone : la demande répond 202 Accepted (§5) et
            // l'analyse se fait en file d'attente (US-11).
            $table->string('status')->default('pending')->comment('pending|processing|completed|failed');
            $table->text('error_message')->nullable();

            // --- Sortie structurée de l'IA (§6) ---
            // JSON : le Structured Output renvoie des listes, pas du texte libre.
            $table->json('symptoms')->nullable()->comment('Symptômes extraits');
            $table->json('red_flags')->nullable()->comment('Drapeaux rouges détectés');
            $table->string('symptom_duration')->nullable()->comment('Durée rapportée des symptômes');
            $table->string('general_condition')->nullable()->comment('État général de l\'animal');
            $table->unsignedTinyInteger('severity_score')->nullable()->comment('Gravité 0-100');
            $table->string('suggested_priority')->nullable()->comment('routine|priority|emergency');
            $table->text('justification')->nullable();

            // --- Traçabilité ---
            $table->string('ai_model')->nullable();
            $table->timestamp('analyzed_at')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('appointment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('triage_assessments');
    }
};
