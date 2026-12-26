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
use App\Daos\AdminUserDao;
use App\Daos\AuthDao;
use App\Daos\ClubSettingsDao;
use App\Services\AdminUserService;
use App\Services\AuthService;
use App\Services\ClubSettingsService;
use App\Contracts\Services\AdminUserServiceInterface;
use App\Services\Contracts\AuthServiceInterface;
use App\Contracts\Services\ClubSettingsServiceInterface;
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
