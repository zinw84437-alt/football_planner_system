<?php

/**
 * Add nullable team foreign keys and placeholder labels to competition_matches.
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
        if (!Schema::hasTable('competition_matches')) {
            return;
        }

        $foreignKeys = Schema::getForeignKeys('competition_matches');
        $dropNames = [];
        foreach ($foreignKeys as $fk) {
            $cols = $fk['columns'] ?? [];
            if (
                in_array('home_team_id', $cols, true)
                || in_array('away_team_id', $cols, true)
            ) {
                $dropNames[] = $fk['name'];
            }
        }

        if ($dropNames !== []) {
            Schema::table('competition_matches', function (Blueprint $table) use (
                $dropNames
            ) {
                foreach ($dropNames as $name) {
                    $table->dropForeign($name);
                }
            });
        }

        $teamIdType = 'bigint';
        foreach (Schema::getColumns('competition_teams') as $col) {
            if (($col['name'] ?? '') === 'id') {
                $teamIdType = strtolower((string) ($col['type_name'] ?? 'bigint'));
                break;
            }
        }

        Schema::table('competition_matches', function (Blueprint $table) use (
            $teamIdType
        ) {
            if ($teamIdType === 'int' || $teamIdType === 'integer') {
                $table->unsignedInteger('home_team_id')->nullable()->change();
                $table->unsignedInteger('away_team_id')->nullable()->change();
            } else {
                $table->unsignedBigInteger('home_team_id')->nullable()->change();
                $table->unsignedBigInteger('away_team_id')->nullable()->change();
            }

            if (!Schema::hasColumn('competition_matches', 'home_placeholder')) {
                $table->string('home_placeholder', 120)
                    ->nullable()
                    ->after('home_team_id');
            }
            if (!Schema::hasColumn('competition_matches', 'away_placeholder')) {
                $table->string('away_placeholder', 120)
                    ->nullable()
                    ->after('away_team_id');
            }
        });

        $existingFks = Schema::getForeignKeys('competition_matches');
        $hasHomeFk = false;
        $hasAwayFk = false;
        foreach ($existingFks as $fk) {
            $cols = $fk['columns'] ?? [];
            if (in_array('home_team_id', $cols, true)) {
                $hasHomeFk = true;
            }
            if (in_array('away_team_id', $cols, true)) {
                $hasAwayFk = true;
            }
        }

        Schema::table('competition_matches', function (Blueprint $table) use (
            $hasHomeFk,
            $hasAwayFk
        ) {
            if (!$hasHomeFk) {
                $table->foreign('home_team_id')
                    ->references('id')
                    ->on('competition_teams')
                    ->nullOnDelete();
            }
            if (!$hasAwayFk) {
                $table->foreign('away_team_id')
                    ->references('id')
                    ->on('competition_teams')
                    ->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('competition_matches')) {
            return;
        }

        Schema::table('competition_matches', function (Blueprint $table) {
            if (Schema::hasColumn('competition_matches', 'home_placeholder')) {
                $table->dropColumn('home_placeholder');
            }
            if (Schema::hasColumn('competition_matches', 'away_placeholder')) {
                $table->dropColumn('away_placeholder');
            }
        });
    }
};
