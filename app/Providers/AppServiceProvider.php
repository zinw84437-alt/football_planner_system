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
use App\Contracts\Daos\ClubSettingsDaoInterface;
use App\Contracts\Daos\CompetitionDaoInterface;
use App\Contracts\Daos\PlayerDashboardDaoInterface;
use App\Contracts\Daos\SquadDaoInterface;
use App\Daos\AdminUserDao;
use App\Daos\AuthDao;
use App\Daos\ClubSettingsDao;
use App\Daos\CompetitionDao;
use App\Daos\PlayerDashboardDao;
use App\Daos\SquadDao;
use App\Services\AdminUserService;
use App\Services\AuthService;
use App\Services\ClubSettingsService;
use App\Services\CompetitionService;
use App\Contracts\Services\AdminUserServiceInterface;
use App\Contracts\Services\AuthServiceInterface;
use App\Contracts\Services\ClubSettingsServiceInterface;
use App\Contracts\Services\CompetitionServiceInterface;
use App\Contracts\Services\PlayerDashboardServiceInterface;
use App\Contracts\Services\SquadServiceInterface;
use App\Services\PlayerDashboardService;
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

        $this->app->bind(
            ClubSettingsDaoInterface::class,
            ClubSettingsDao::class
        );
        $this->app->bind(
            ClubSettingsServiceInterface::class,
            ClubSettingsService::class
        );

        $this->app->bind(AdminUserDaoInterface::class, AdminUserDao::class);
        $this->app->bind(
            AdminUserServiceInterface::class,
            AdminUserService::class
        );

        $this->app->bind(
            CompetitionDaoInterface::class,
            CompetitionDao::class
        );
        $this->app->bind(
            CompetitionServiceInterface::class,
            CompetitionService::class
        );

        $this->app->bind(SquadDaoInterface::class, SquadDao::class);
        $this->app->bind(SquadServiceInterface::class, SquadService::class);

        $this->app->bind(
            PlayerDashboardDaoInterface::class,
            PlayerDashboardDao::class
        );
        $this->app->bind(
            PlayerDashboardServiceInterface::class,
            PlayerDashboardService::class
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
