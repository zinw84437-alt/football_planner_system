<?php

/**
 * Application service provider for interface bindings.
 *
 * @category Provider
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Providers;

use App\Contracts\Daos\AuthDaoInterface;
use App\Contracts\Daos\FixtureDaoInterface;
use App\Contracts\Daos\PlayerDashboardDaoInterface;
use App\Contracts\Daos\ReportDaoInterface;
use App\Contracts\Daos\SquadDaoInterface;
use App\Contracts\Daos\TrainingNoticeDaoInterface;
use App\Contracts\Services\AuthServiceInterface;
use App\Contracts\Services\FixtureServiceInterface;
use App\Contracts\Services\PlayerDashboardServiceInterface;
use App\Contracts\Services\ReportServiceInterface;
use App\Contracts\Services\SquadServiceInterface;
use App\Contracts\Services\TrainingNoticeServiceInterface;
use App\Daos\AuthDao;
use App\Daos\FixtureDao;
use App\Daos\PlayerDashboardDao;
use App\Daos\ReportDao;
use App\Daos\SquadDao;
use App\Daos\TrainingNoticeDao;
use App\Services\AuthService;
use App\Services\FixtureService;
use App\Services\PlayerDashboardService;
use App\Services\ReportService;
use App\Services\SquadService;
use App\Services\TrainingNoticeService;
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
            TrainingNoticeDaoInterface::class,
            TrainingNoticeDao::class
        );
        $this->app->bind(
            TrainingNoticeServiceInterface::class,
            TrainingNoticeService::class
        );
        $this->app->bind(FixtureDaoInterface::class, FixtureDao::class);
        $this->app->bind(
            FixtureServiceInterface::class,
            FixtureService::class
        );
        $this->app->bind(ReportDaoInterface::class, ReportDao::class);
        $this->app->bind(ReportServiceInterface::class, ReportService::class);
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
