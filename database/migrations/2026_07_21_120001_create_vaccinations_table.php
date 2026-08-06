<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Carnet de vaccination (Epic 8 : US-26, US-27).
     */
    public function up(): void
    {
        Schema::create('vaccinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('veterinarian_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('vaccine_name');
            $table->date('vaccination_date');
            $table->date('reminder_date')->nullable()->comment('Date de rappel prévue');

            // Sans cette colonne, le job quotidien de rappel (US-27) renotifierait
            // le propriétaire à chaque exécution.
            $table->timestamp('reminder_sent_at')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['reminder_date', 'reminder_sent_at']);
            $table->index('animal_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vaccinations');
    }
};
