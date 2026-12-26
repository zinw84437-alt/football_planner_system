<?php

/**
 * Add is_captain column to players and competition_team_players tables.
 *
 * @category Migration
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (
            Schema::hasTable('players')
            && !Schema::hasColumn('players', 'is_captain')
        ) {
            Schema::table('players', function (Blueprint $table) {
                $table->boolean('is_captain')
                    ->default(false)
                    ->after('lineup_role');
            });
        }

        if (
            Schema::hasTable('competition_team_players')
            && !Schema::hasColumn('competition_team_players', 'is_captain')
        ) {
            Schema::table('competition_team_players', function (Blueprint $table) {
                $table->boolean('is_captain')
                    ->default(false)
                    ->after('lineup_role');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (
            Schema::hasTable('players')
            && Schema::hasColumn('players', 'is_captain')
        ) {
            Schema::table('players', function (Blueprint $table) {
                $table->dropColumn('is_captain');
            });
        }

        if (
            Schema::hasTable('competition_team_players')
            && Schema::hasColumn('competition_team_players', 'is_captain')
        ) {
            Schema::table('competition_team_players', function (Blueprint $table) {
                $table->dropColumn('is_captain');
            });
        }
    }
};
