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
        Schema::create('team_profile', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->engine = 'InnoDB';

            $table->unsignedTinyInteger('id')->primary()->default(1);
            $table->string('team_name', 120)->default('ကျွန်ုပ်တို့အသင်း');
            $table->string('team_logo', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('coach_name', 120)->default('');
            $table->string('home_venue', 190)->default('');
            $table->string('competition', 120)->default('');
            $table->string('season', 30)->default('2026/27');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        $club = Schema::hasTable('club_settings')
            ? DB::table('club_settings')->where('id', 1)->first()
            : null;

        DB::table('team_profile')->insertOrIgnore([
            'id' => 1,
            'team_name' => $club->club_name ?? 'ကျွန်ုပ်တို့အသင်း',
            'competition' => $club->competition ?? '',
            'home_venue' => $club->home_ground ?? '',
            'season' => $club->season ?? '2026/27',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('team_profile');
    }
};
