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
        Schema::create('team_requirements', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->engine = 'InnoDB';

            $table->id();
            $table->unsignedBigInteger('team_id')->nullable()->default(1);
            $table->unsignedBigInteger('competition_team_id')->nullable();
            $table->string('team_name', 120)->default('');
            $table->string('title', 150);
            $table->enum('category', ['equipment', 'medical', 'logistics', 'tactical', 'other'])->default('equipment');
            $table->string('quantity', 60)->default('');
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');
            $table->enum('status', ['needed', 'ordered', 'ready'])->default('needed');
            $table->boolean('admin_seen')->default(false);
            $table->boolean('coach_unread')->default(false);
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->dateTime('replied_at')->nullable();
            $table->string('admin_note', 500)->default('');
            $table->string('admin_reply', 500)->default('');
            $table->text('notes')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['status', 'priority'], 'idx_team_requirements_status_priority');
            $table->index(['admin_seen', 'created_at'], 'idx_team_requirements_admin_seen');
            $table->index(['coach_unread', 'replied_at'], 'idx_team_requirements_coach_unread');
            $table->index(['team_id', 'competition_team_id'], 'idx_team_requirements_team');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('team_requirements');
    }
};
