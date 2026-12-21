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
        Schema::create('news_announcements', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->engine = 'InnoDB';

            $table->id();
            $table->string('title', 180);
            $table->text('body');
            $table->boolean('is_published')->default(true);
            $table->enum('target_audience', ['fan', 'all', 'player', 'coach', 'team'])->default('all');
            $table->unsignedBigInteger('team_id')->nullable();
            $table->unsignedBigInteger('competition_team_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['is_published', 'created_at'], 'idx_published_created');
            $table->index(['target_audience', 'team_id', 'competition_team_id'], 'idx_announcements_audience_team');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news_announcements');
    }
};
