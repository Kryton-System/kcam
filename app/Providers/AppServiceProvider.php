<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Prevent N+1 queries in non-production environments
        Model::preventLazyLoading(! $this->app->isProduction());

        // Production passwords must not appear in known breaches.
        Password::defaults(fn (): Password => Password::min(8)->when(
            $this->app->isProduction(),
            fn (Password $rule): Password => $rule->uncompromised(),
        ));

        // {account} route parameters only ever resolve to a login of the signed in user's school.
        Route::bind('account', fn (string $value): User => User::query()
            ->where('school_id', Auth::user()?->school_id)
            ->whereNotNull('school_id')
            ->findOrFail((int) $value));

        // Resolve factory names for modular domain models
        Factory::guessFactoryNamesUsing(function (string $modelName): string {
            $classBasename = class_basename($modelName);

            return 'Database\\Factories\\'.$classBasename.'Factory';
        });
    }
}
