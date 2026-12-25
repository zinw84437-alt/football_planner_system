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
        Schema::table('school_competitions', function (Blueprint $table) {
            $table->enum('scope', ['internal', 'varsity'])->default('internal')->after('format');
        });

        Schema::table('competition_teams', function (Blueprint $table) {
            $table->enum('scope', ['internal', 'varsity'])->default('internal')->after('group_name');
        });

        Schema::table('team_profile', function (Blueprint $table) {
            $table->enum('scope', ['internal', 'varsity'])->default('varsity')->after('team_name');
        });

        Schema::table('fixtures', function (Blueprint $table) {
            $table->enum('scope', ['internal', 'varsity'])->default('varsity')->after('competition');
        });

        DB::table('team_profile')
            ->where('id', 1)
            ->orWhereRaw("LOWER(TRIM(team_name)) = 'phoenix f.c'")
            ->update(['scope' => 'varsity']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('school_competitions', function (Blueprint $table) {
            $table->dropColumn('scope');
        });

        Schema::table('competition_teams', function (Blueprint $table) {
            $table->dropColumn('scope');
        });

        Schema::table('team_profile', function (Blueprint $table) {
            $table->dropColumn('scope');
        });

        Schema::table('fixtures', function (Blueprint $table) {
            $table->dropColumn('scope');
        });
    }
};
