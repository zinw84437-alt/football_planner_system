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
        Schema::create('player_cards', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->engine = 'InnoDB';

            $table->id();
            $table->foreignId('player_id')->nullable()->constrained('players')->cascadeOnDelete();
            $table->foreignId('fixture_id')->nullable()->constrained('fixtures')->cascadeOnDelete();
            $table->foreignId('competition_match_id')->nullable()->constrained('competition_matches')->cascadeOnDelete();
            $table->string('player_name', 120)->default('');
            $table->string('team_name', 120)->default('');
            $table->enum('card_type', ['yellow', 'red']);
            $table->unsignedSmallInteger('minute');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['player_id', 'fixture_id'], 'idx_player_cards_player_fixture');
            $table->index(['fixture_id', 'minute'], 'idx_player_cards_fixture_minute');
            $table->index(['player_id', 'competition_match_id'], 'idx_player_cards_player_comp_match');
            $table->index(['competition_match_id', 'minute'], 'idx_player_cards_comp_match_minute');
            $table->index(['player_id', 'card_type'], 'idx_player_cards_player_type');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement(
                'ALTER TABLE player_cards ADD CONSTRAINT chk_player_card_match CHECK ((fixture_id IS NOT NULL AND competition_match_id IS NULL) OR (fixture_id IS NULL AND competition_match_id IS NOT NULL))'
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('player_cards');
    }
};
