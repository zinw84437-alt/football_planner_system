<?php

/**
 * Main database seeder.
 *
 * @category Seeder
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * SystemName : Football Planner System
 * ModuleName : Core
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
        ]);
    }
}
