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
        Schema::create('competition_teams', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->engine = 'InnoDB';

            $table->id();
            $table->foreignId('competition_id')->constrained('school_competitions')->cascadeOnDelete();
            $table->string('team_name', 120);
            $table->string('group_name', 80)->default('');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['competition_id', 'team_name'], 'uq_competition_team');
            $table->index(['competition_id', 'group_name'], 'idx_competition_teams_comp_group');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competition_teams');
    }
};
