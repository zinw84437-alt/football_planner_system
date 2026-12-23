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
        Schema::create('school_competitions', function (Blueprint $table) {

            $table->id();
            $table->string('name', 150);
            $table->string('season', 30)->default('');
            $table->enum('format', ['round_robin', 'groups'])->default('round_robin');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('venue', 190)->default('');
            $table->enum('status', ['planning', 'active', 'completed'])->default('planning');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index('status', 'idx_school_competitions_status');
            $table->index('starts_on', 'idx_school_competitions_starts_on');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_competitions');
    }
};
