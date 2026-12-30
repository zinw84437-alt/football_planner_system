<?php

/**
 * Ensure notice_acknowledgements and notice_replies tables exist.
 *
 * @category Migration
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $useInt = $this->usesUnsignedIntUsersKey();

        if (!Schema::hasTable('notice_acknowledgements')) {
            Schema::create('notice_acknowledgements', function (
                Blueprint $table
            ) use ($useInt) {
                $table->id();
                $table->string('notice_type', 32)->default('announcement');
                $table->unsignedBigInteger('notice_id');
                if ($useInt) {
                    $table->unsignedInteger('user_id');
                } else {
                    $table->unsignedBigInteger('user_id');
                }
                $table->foreign('user_id')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete();
                $table->timestamp('acknowledged_at')->useCurrent();
                $table->unique(
                    ['notice_type', 'notice_id', 'user_id'],
                    'uq_notice_ack_user'
                );
                $table->index(
                    ['notice_type', 'notice_id'],
                    'idx_notice_ack_lookup'
                );
            });
        }

        if (!Schema::hasTable('notice_replies')) {
            Schema::create('notice_replies', function (
                Blueprint $table
            ) use ($useInt) {
                $table->id();
                $table->string('notice_type', 32)->default('announcement');
                $table->unsignedBigInteger('notice_id');
                if ($useInt) {
                    $table->unsignedInteger('user_id');
                } else {
                    $table->unsignedBigInteger('user_id');
                }
                $table->foreign('user_id')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete();
                $table->string('reply_text', 500);
                $table->timestamp('created_at')->useCurrent();
                $table->index(
                    ['notice_type', 'notice_id', 'created_at'],
                    'idx_notice_replies_lookup'
                );
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notice_replies');
        Schema::dropIfExists('notice_acknowledgements');
    }

    /**
     * Detect whether users.id is an unsigned 32-bit integer.
     */
    private function usesUnsignedIntUsersKey(): bool
    {
        $driver = Schema::getConnection()->getDriverName();
        if (!in_array($driver, ['mysql', 'mariadb'], true)) {
            return false;
        }

        $col = DB::selectOne("SHOW COLUMNS FROM `users` LIKE 'id'");
        if (!$col || empty($col->Type)) {
            return false;
        }

        $type = strtolower((string) $col->Type);

        return str_starts_with($type, 'int(') || $type === 'int unsigned';
    }
};
