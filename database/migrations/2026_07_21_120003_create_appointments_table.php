<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_animal')->constrained('animals')->cascadeOnDelete();
            $table->foreignId('id_veterinarian')->constrained('users')->cascadeOnDelete();
            $table->timestamp('request_date');
            $table->date('appointment_date');
            $table->time('appointment_time');
            $table->integer('duration')->comment('Duration in minutes');
            $table->text('reason')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'completed'])->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
