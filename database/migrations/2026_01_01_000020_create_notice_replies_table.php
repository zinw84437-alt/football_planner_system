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
        Schema::create('notice_replies', function (Blueprint $table) {

            $table->id();
            $table->string('notice_type', 32)->default('announcement');
            $table->unsignedBigInteger('notice_id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reply_text', 500);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['notice_type', 'notice_id', 'created_at'], 'idx_notice_replies_lookup');
            $table->index(['user_id', 'notice_id'], 'idx_notice_replies_user');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notice_replies');
    }
};
