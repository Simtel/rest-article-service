<?php

namespace App\Providers;

use App\Contracts\ArticleRepositoryInterface;
use App\Repositories\ArticleRepository;
use App\Services\Validation\ArticleValidationService;
use App\Services\Validation\TagValidationService;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Factory as ValidatorFactory;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    #[\Override]
    public function register(): void
    {
        $this->app->bind(ArticleRepositoryInterface::class, ArticleRepository::class);

        // Route the concrete factory to Lumen's 'validator' binding, which is
        // the only one wired with a database presence verifier (needed for
        // unique/exists rules). Without this the container autowires a bare
        // factory and every unique rule blows up with "Presence verifier
        // has not been set".
        $this->app->alias('validator', ValidatorFactory::class);

        // Register validation services
        $this->app->singleton(ArticleValidationService::class);
        $this->app->singleton(TagValidationService::class);
    }
}
