<?php

/**
 * Add columns for competition rules, team coaches, and match stages.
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
            Schema::hasTable('school_competitions')
            && !Schema::hasColumn('school_competitions', 'rules_json')
        ) {
            Schema::table('school_competitions', function (Blueprint $table) {
                $table->text('rules_json')->nullable()->after('notes');
            });
        }

        if (
            Schema::hasTable('competition_teams')
            && !Schema::hasColumn('competition_teams', 'coach_id')
        ) {
            Schema::table('competition_teams', function (Blueprint $table) {
                $table->unsignedBigInteger('coach_id')
                    ->nullable()
                    ->after('group_name');
            });
        }

        if (Schema::hasTable('competition_matches')) {
            Schema::table('competition_matches', function (Blueprint $table) {
                if (!Schema::hasColumn('competition_matches', 'stage')) {
                    $table->string('stage', 30)
                        ->default('group')
                        ->after('group_name');
                }
                if (
                    !Schema::hasColumn(
                        'competition_matches',
                        'decided_winner_id'
                    )
                ) {
                    $table->unsignedBigInteger('decided_winner_id')
                        ->nullable()
                        ->after('away_score');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (
            Schema::hasTable('school_competitions')
            && Schema::hasColumn('school_competitions', 'rules_json')
        ) {
            Schema::table('school_competitions', function (Blueprint $table) {
                $table->dropColumn('rules_json');
            });
        }

        if (
            Schema::hasTable('competition_teams')
            && Schema::hasColumn('competition_teams', 'coach_id')
        ) {
            Schema::table('competition_teams', function (Blueprint $table) {
                $table->dropColumn('coach_id');
            });
        }

        if (Schema::hasTable('competition_matches')) {
            Schema::table('competition_matches', function (Blueprint $table) {
                if (Schema::hasColumn('competition_matches', 'stage')) {
                    $table->dropColumn('stage');
                }
                if (
                    Schema::hasColumn(
                        'competition_matches',
                        'decided_winner_id'
                    )
                ) {
                    $table->dropColumn('decided_winner_id');
                }
            });
        }
    }
};
