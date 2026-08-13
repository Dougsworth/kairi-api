<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // A missing eager-load should fail loudly in development rather than
        // quietly firing a query per row.
        Model::preventLazyLoading(! $this->app->isProduction());

        // The spec is generated from the routes themselves, so it cannot drift
        // from what the API actually serves the way a hand-written one does.
        Scramble::routes(fn (Route $route) => in_array($route->uri, ['/', 'health'], true)
            || str_starts_with($route->uri, 'v1/'));

        Scramble::registerUiRoute('docs');
        Scramble::registerJsonSpecificationRoute('openapi.json');
    }
}
