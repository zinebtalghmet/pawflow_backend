<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Demandes de rendez-vous (Epic 3).
     *
     * À la création (US-10) le propriétaire ne fournit que l'animal, le motif et
     * une préférence de date. Le vétérinaire et le créneau ne sont attribués
     * qu'après l'analyse IA (US-12) : ces colonnes sont donc nullable.
     */
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('veterinarian_id')->nullable()->constrained('users')->nullOnDelete();

            // --- Saisi par le propriétaire (US-10) ---
            $table->text('reason')->comment('Motif de consultation, envoyé à l\'IA');
            $table->date('preferred_date')->nullable()->comment('Préférence de date');
            $table->timestamp('requested_at')->useCurrent();

            // --- Attribué après analyse IA (US-12) ---
            $table->date('scheduled_date')->nullable();
            $table->time('scheduled_time')->nullable();
            $table->unsignedSmallInteger('duration')->default(30)->comment('Durée en minutes');

            $table->string('status')->default('pending_analysis');

            // Priorité effective : proposée par l'IA, modifiable par le vétérinaire
            // (US-17). L'analyse d'origine reste intacte dans triage_assessments,
            // ce qui garantit que l'IA n'est pas décisionnaire (§7).
            $table->string('priority')->nullable();
            $table->foreignId('priority_overridden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('priority_overridden_at')->nullable();

            // --- Cycle de vie ---
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();

            $table->index(['veterinarian_id', 'scheduled_date']);
            $table->index(['status', 'priority']);
            $table->index('animal_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
