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
        Schema::create('fixtures', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->engine = 'InnoDB';

            $table->id();
            $table->string('home_team', 120);
            $table->string('away_team', 120);
            $table->dateTime('kickoff');
            $table->string('competition', 120)->default('League');
            $table->string('venue', 190)->default('');
            $table->unsignedTinyInteger('home_score')->nullable();
            $table->unsignedTinyInteger('away_score')->nullable();
            $table->enum('status', ['scheduled', 'completed', 'cancelled'])->default('scheduled');
            $table->timestamp('created_at')->useCurrent();

            $table->index('kickoff', 'idx_fixtures_kickoff');
            $table->index('status', 'idx_fixtures_status');
            $table->index(['status', 'kickoff'], 'idx_fixtures_status_kickoff');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fixtures');
    }
};
