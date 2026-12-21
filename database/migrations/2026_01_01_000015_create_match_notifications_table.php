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
        Schema::create('match_notifications', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->engine = 'InnoDB';

            $table->id();
            $table->enum('match_type', ['fixture', 'competition']);
            $table->unsignedBigInteger('match_id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('dismissed_kickoff');
            $table->dateTime('dismissed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['match_type', 'match_id', 'user_id'], 'uq_match_notif_user');
            $table->index(['user_id', 'match_type', 'match_id'], 'idx_match_notif_user');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('match_notifications');
    }
};
