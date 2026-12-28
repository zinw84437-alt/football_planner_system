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
use App\Contracts\Daos\FanPortalDaoInterface;
use App\Contracts\Daos\SquadDaoInterface;
use App\Contracts\Services\FanPortalServiceInterface;
use App\Contracts\Services\SquadServiceInterface;
use App\Daos\AuthDao;
use App\Daos\FanPortalDao;
use App\Daos\SquadDao;
use App\Services\AuthService;
use App\Services\Contracts\AuthServiceInterface;
use App\Services\FanPortalService;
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
        $this->app->bind(
            FanPortalDaoInterface::class,
            FanPortalDao::class
        );
        $this->app->bind(
            FanPortalServiceInterface::class,
            FanPortalService::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
