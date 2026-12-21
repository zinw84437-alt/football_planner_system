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
        Schema::create('training_sessions', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->engine = 'InnoDB';

            $table->id();
            $table->unsignedBigInteger('team_id')->nullable()->default(1);
            $table->unsignedBigInteger('competition_team_id')->nullable();
            $table->string('coach_name', 120)->default('');
            $table->string('title', 150);
            $table->dateTime('starts_at');
            $table->string('location', 190)->default('');
            $table->text('notes')->nullable();
            $table->enum('status', ['scheduled', 'completed', 'cancelled'])->default('scheduled');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index('starts_at', 'idx_training_sessions_starts_at');
            $table->index(['team_id', 'competition_team_id'], 'idx_training_sessions_team');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_sessions');
    }
};
