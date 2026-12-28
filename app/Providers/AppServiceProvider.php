<?php

/**
 * Application service provider for interface bindings.
 *
 * @category Provider
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Providers;

use App\Contracts\Daos\AdminUserDaoInterface;
use App\Contracts\Daos\AuthDaoInterface;
use App\Contracts\Daos\ProfileDaoInterface;
use App\Contracts\Daos\SquadDaoInterface;
use App\Contracts\Services\ProfileServiceInterface;
use App\Contracts\Services\SquadServiceInterface;
use App\Daos\AuthDao;
use App\Daos\ProfileDao;
use App\Daos\SquadDao;
use App\Services\AuthService;
use App\Services\Contracts\AuthServiceInterface;
use App\Services\ProfileService;
use App\Services\SquadService;
use Illuminate\Support\ServiceProvider;

/**
 * SystemName : Football Planner System
 * ModuleName : Core
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AuthDaoInterface::class, AuthDao::class);
        $this->app->bind(AuthServiceInterface::class, AuthService::class);
        $this->app->bind(SquadDaoInterface::class, SquadDao::class);
        $this->app->bind(SquadServiceInterface::class, SquadService::class);
        $this->app->bind(ProfileDaoInterface::class, ProfileDao::class);
        $this->app->bind(ProfileServiceInterface::class, ProfileService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
