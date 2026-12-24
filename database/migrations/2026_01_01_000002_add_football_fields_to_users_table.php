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
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'coach', 'player'])->default('player')->after('password');
            $table->foreignId('player_id')
                ->nullable()
                ->unique('uq_users_player_id')
                ->after('role')
                ->constrained('players')
                ->restrictOnDelete();
            $table->unsignedBigInteger('coach_team_id')->nullable()->default(1)->after('player_id');
            $table->unsignedBigInteger('coach_competition_team_id')->nullable()->after('coach_team_id');
            $table->string('profile_image', 255)->nullable()->after('coach_competition_team_id');
            $table->string('phone', 30)->nullable()->after('profile_image');
            $table->string('bio', 500)->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('bio');

            $table->index('role', 'idx_users_role');
            $table->index('coach_competition_team_id', 'idx_users_coach_comp_team');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['player_id']);
            $table->dropUnique('uq_users_player_id');
            $table->dropIndex('idx_users_role');
            $table->dropIndex('idx_users_coach_comp_team');
            $table->dropColumn([
                'role',
                'player_id',
                'coach_team_id',
                'coach_competition_team_id',
                'profile_image',
                'phone',
                'bio',
                'is_active',
            ]);
        });
    }
};
