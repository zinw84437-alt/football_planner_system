<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('match_injuries', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->engine = 'InnoDB';

            $table->id();
            $table->foreignId('player_id')->nullable()->constrained('players')->nullOnDelete();
            $table->foreignId('fixture_id')->nullable()->constrained('fixtures')->cascadeOnDelete();
            $table->foreignId('competition_match_id')->nullable()->constrained('competition_matches')->cascadeOnDelete();
            $table->string('player_name', 120);
            $table->string('team_name', 120)->default('');
            $table->unsignedSmallInteger('minute')->nullable();
            $table->string('note', 255)->default('');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['fixture_id', 'minute'], 'idx_match_injuries_fixture');
            $table->index(['competition_match_id', 'minute'], 'idx_match_injuries_comp_match');
            $table->index('player_id', 'idx_match_injuries_player');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement(
                'ALTER TABLE match_injuries ADD CONSTRAINT chk_match_injury_match CHECK ((fixture_id IS NOT NULL AND competition_match_id IS NULL) OR (fixture_id IS NULL AND competition_match_id IS NOT NULL))'
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('match_injuries');
    }
};
