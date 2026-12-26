<?php

/**
 * Create match_goals table for fixture and competition match goal events.
 *
 * @category Migration
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('match_goals')) {
            return;
        }

        $useInt = $this->usesUnsignedIntPrimaryKeys();

        Schema::create('match_goals', function (Blueprint $table) use ($useInt) {
            $table->id();

            if ($useInt) {
                $table->unsignedInteger('player_id')->nullable();
                $table->unsignedInteger('fixture_id')->nullable();
                $table->unsignedInteger('competition_match_id')->nullable();
                $table->unsignedInteger('created_by')->nullable();
            } else {
                $table->unsignedBigInteger('player_id')->nullable();
                $table->unsignedBigInteger('fixture_id')->nullable();
                $table->unsignedBigInteger('competition_match_id')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
            }

            $table->foreign('player_id')
                ->references('id')
                ->on('players')
                ->nullOnDelete();
            $table->foreign('fixture_id')
                ->references('id')
                ->on('fixtures')
                ->cascadeOnDelete();
            $table->foreign('competition_match_id')
                ->references('id')
                ->on('competition_matches')
                ->cascadeOnDelete();
            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->string('player_name', 120);
            $table->string('team_name', 120)->default('');
            $table->unsignedSmallInteger('minute');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['fixture_id', 'minute'], 'idx_match_goals_fixture');
            $table->index(
                ['competition_match_id', 'minute'],
                'idx_match_goals_comp_match'
            );
            $table->index('player_id', 'idx_match_goals_player');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement(
                'ALTER TABLE match_goals ADD CONSTRAINT chk_match_goal_match '
                . 'CHECK ((fixture_id IS NOT NULL AND competition_match_id IS NULL) '
                . 'OR (fixture_id IS NULL AND competition_match_id IS NOT NULL))'
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('match_goals');
    }

    /**
     * Detect whether existing tables use 32-bit unsigned integer keys.
     */
    private function usesUnsignedIntPrimaryKeys(): bool
    {
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return false;
        }

        $col = DB::selectOne("SHOW COLUMNS FROM `players` LIKE 'id'");
        if (!$col || empty($col->Type)) {
            return false;
        }

        $type = strtolower((string) $col->Type);

        return str_starts_with($type, 'int(') || $type === 'int unsigned';
    }
};
