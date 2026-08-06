<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Compte rendu de consultation (Epic 7 : US-23 observations,
     * US-24 diagnostic, US-25 traitement).
     *
     * Rattaché à l'animal en plus du rendez-vous : le dossier médical se consulte
     * par animal (US-09), et la suppression d'un rendez-vous ne doit pas trouer
     * l'historique de santé.
     */
    public function up(): void
    {
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('veterinarian_id')->nullable()->constrained('users')->nullOnDelete();

            $table->date('consultation_date');
            $table->text('observations')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('treatment')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['animal_id', 'consultation_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_records');
    }
};
