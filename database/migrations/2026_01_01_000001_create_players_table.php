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
        Schema::create('players', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->engine = 'InnoDB';

            $table->id();
            $table->unsignedBigInteger('team_id')->nullable()->default(1);
            $table->string('full_name', 120);
            $table->unsignedSmallInteger('shirt_number')->nullable();
            $table->string('position', 50)->default('');
            $table->enum('availability', ['available', 'injured', 'unavailable'])->default('available');
            $table->string('availability_note', 255)->default('');
            $table->dateTime('availability_updated_at')->nullable();
            $table->enum('lineup_role', ['starter', 'bench', 'reserve'])->default('starter');
            $table->unsignedSmallInteger('appearances')->default(0);
            $table->unsignedSmallInteger('goals')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->index('team_id', 'idx_players_team_id');
            $table->index(['shirt_number', 'full_name'], 'idx_players_shirt_name');
            $table->index('availability', 'idx_players_availability');
            $table->index('lineup_role', 'idx_players_lineup');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('players');
    }
};
