<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->unique()->constrained()->restrictOnDelete();
            $table->string('title', 180);
            $table->dateTime('closes_at')->nullable();
            $table->boolean('is_published')->default(false);
        });
        Schema::create('survey_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained()->restrictOnDelete();
            $table->string('prompt', 500);
            $table->enum('type', ['rating', 'text']);
            $table->unsignedSmallInteger('position');
            $table->boolean('required');
        });
        Schema::create('survey_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained()->restrictOnDelete();
            $table->foreignId('registration_id')->constrained()->restrictOnDelete();
            $table->dateTime('submitted_at');
            $table->unique(['survey_id', 'registration_id']);
        });
        Schema::create('survey_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('response_id')->constrained('survey_responses')->restrictOnDelete();
            $table->foreignId('question_id')->constrained('survey_questions')->restrictOnDelete();
            $table->unsignedTinyInteger('rating_value')->nullable();
            $table->text('text_value')->nullable();
            $table->unique(['response_id', 'question_id']);
        });
        DB::statement('ALTER TABLE survey_answers ADD CONSTRAINT survey_rating_range CHECK (rating_value BETWEEN 1 AND 5)');
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_answers');
        Schema::dropIfExists('survey_responses');
        Schema::dropIfExists('survey_questions');
        Schema::dropIfExists('surveys');
    }
};
