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
        Schema::create('competition_team_players', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->engine = 'InnoDB';

            $table->id();
            $table->foreignId('competition_id')->constrained('school_competitions')->cascadeOnDelete();
            $table->foreignId('competition_team_id')->constrained('competition_teams')->cascadeOnDelete();
            $table->foreignId('player_id')->constrained('players')->cascadeOnDelete();
            $table->unsignedSmallInteger('shirt_number')->nullable();
            $table->string('position', 50)->default('');
            $table->enum('lineup_role', ['starter', 'bench', 'reserve'])->default('starter');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['competition_id', 'player_id'], 'uq_comp_player');
            $table->unique(['competition_team_id', 'player_id'], 'uq_comp_team_player');
            $table->index('competition_team_id', 'idx_comp_team_players_team');
            $table->index('player_id', 'idx_comp_team_players_player');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competition_team_players');
    }
};
