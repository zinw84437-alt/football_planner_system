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
        Schema::create('club_settings', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->engine = 'InnoDB';

            $table->unsignedTinyInteger('id')->primary()->default(1);
            $table->string('club_name', 120)->default('ကျွန်ုပ်တို့အသင်း');
            $table->string('competition', 120)->default('');
            $table->string('home_ground', 190)->default('');
            $table->string('season', 30)->default('2026/27');
        });

        DB::table('club_settings')->insertOrIgnore(['id' => 1]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('club_settings');
    }
};
