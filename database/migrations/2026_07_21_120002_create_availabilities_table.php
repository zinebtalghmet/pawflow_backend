<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Horaires de consultation d'un vétérinaire (US-18, US-19).
     * Sert de base au calcul des créneaux libres lors de l'attribution.
     */
    public function up(): void
    {
        Schema::create('availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('veterinarian_id')->constrained('users')->cascadeOnDelete();
            $table->enum('day_of_week', [
                'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday',
            ]);
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('consultation_duration')->default(30)
                ->comment('Durée d\'un créneau, en minutes');

            // Permet de désactiver un horaire sans le supprimer (US-19).
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['veterinarian_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('availabilities');
    }
};
