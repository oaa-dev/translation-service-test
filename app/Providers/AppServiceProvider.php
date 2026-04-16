<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\LocaleRepository;
use App\Repositories\TranslationGroupRepository;
use App\Repositories\TranslationRepository;
use App\Services\Contracts\LocaleServiceInterface;
use App\Services\Contracts\TranslationGroupServiceInterface;
use App\Services\Contracts\TranslationServiceInterface;
use App\Services\LocaleService;
use App\Services\TranslationGroupService;
use App\Services\TranslationService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LocaleRepository::class);
        $this->app->singleton(TranslationRepository::class);
        $this->app->singleton(TranslationGroupRepository::class);

        $this->app->bind(LocaleServiceInterface::class, LocaleService::class);
        $this->app->bind(TranslationServiceInterface::class, TranslationService::class);
        $this->app->bind(TranslationGroupServiceInterface::class, TranslationGroupService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
