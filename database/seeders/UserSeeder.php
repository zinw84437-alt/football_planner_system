<?php

/**
 * Seeder for default Admin, Coach, and Player accounts.
 *
 * @category Seeder
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * SystemName : Football Planner System
 * ModuleName : Auth
 */
class UserSeeder extends Seeder
{
    /**
     * Seed default role accounts into the users table.
     */
    public function run(): void
    {
        $password = Hash::make('password123');

        $accounts = [
            [
                'full_name' => 'Admin User',
                'email' => 'admin@ucsh.edu.mm',
                'password_hash' => $password,
                'role' => 'admin',
                'is_active' => 1,
            ],
            [
                'full_name' => 'Coach User',
                'email' => 'coach@ucsh.edu.mm',
                'password_hash' => $password,
                'role' => 'coach',
                'is_active' => 1,
            ],
            [
                'full_name' => 'Player User',
                'email' => 'player@ucsh.edu.mm',
                'password_hash' => $password,
                'role' => 'player',
                'is_active' => 1,
            ],
        ];

        foreach ($accounts as $account) {
            DB::table('users')->updateOrInsert(
                ['email' => $account['email']],
                $account
            );
        }
    }
}
