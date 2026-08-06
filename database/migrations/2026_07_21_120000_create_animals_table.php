<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Animaux d'un propriétaire (Epic 2).
     */
    public function up(): void
    {
        Schema::create('animals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('species');
            $table->string('breed')->nullable()->comment('Race');

            // Nullable : à l'ajout d'un animal (US-05) le propriétaire ne connaît
            // pas toujours ces informations.
            $table->enum('gender', ['male', 'female'])->nullable();
            $table->date('birth_date')->nullable();
            $table->decimal('weight', 5, 2)->nullable()->comment('Poids en kg');

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('animals');
    }
};
