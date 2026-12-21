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
        Schema::create('competition_matches', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->engine = 'InnoDB';

            $table->id();
            $table->foreignId('competition_id')->constrained('school_competitions')->cascadeOnDelete();
            $table->string('group_name', 80)->default('');
            $table->foreignId('home_team_id')->constrained('competition_teams')->cascadeOnDelete();
            $table->foreignId('away_team_id')->constrained('competition_teams')->cascadeOnDelete();
            $table->dateTime('kickoff');
            $table->string('venue', 190)->default('');
            $table->unsignedTinyInteger('home_score')->nullable();
            $table->unsignedTinyInteger('away_score')->nullable();
            $table->enum('status', ['scheduled', 'completed', 'cancelled'])->default('scheduled');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['competition_id', 'kickoff'], 'idx_competition_matches_comp_kickoff');
            $table->index(['competition_id', 'group_name', 'status'], 'idx_competition_matches_comp_group_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competition_matches');
    }
};
