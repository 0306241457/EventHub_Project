<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizer_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 180);
            $table->text('description');
            $table->string('location');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('registration_deadline');
            $table->dateTime('checkin_opens_at');
            $table->unsignedInteger('capacity');
            $table->enum('status', ['draft', 'published', 'completed', 'cancelled'])->default('draft');
            $table->timestamps();
            $table->index(['status', 'starts_at']);
        });
        DB::statement('ALTER TABLE events ADD CONSTRAINT events_positive_capacity CHECK (capacity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
