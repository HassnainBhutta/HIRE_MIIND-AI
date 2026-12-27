<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('users')->cascadeOnDelete();
            $table->string('cv_file_path');
            $table->longText('cv_raw_text')->nullable();
            $table->unsignedInteger('ai_match_score')->nullable();
            $table->json('ai_matched_skills')->nullable();
            $table->json('ai_missing_skills')->nullable();
            $table->text('ai_summary')->nullable();
            $table->enum('stage', [
                'applied',
                'shortlisted',
                'interview_pending',
                'interviewed',
                'rejected',
                'hired',
            ])->default('applied')->index();
            $table->timestamps();

            $table->unique(['job_id', 'candidate_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
