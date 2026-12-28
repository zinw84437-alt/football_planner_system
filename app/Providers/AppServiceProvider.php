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
use App\Contracts\Daos\SquadDaoInterface;
use App\Contracts\Daos\TrainingNoticeDaoInterface;
use App\Contracts\Services\AuthServiceInterface;
use App\Contracts\Services\SquadServiceInterface;
use App\Contracts\Services\TrainingNoticeServiceInterface;
use App\Daos\AuthDao;
use App\Daos\SquadDao;
use App\Daos\TrainingNoticeDao;
use App\Services\AuthService;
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
