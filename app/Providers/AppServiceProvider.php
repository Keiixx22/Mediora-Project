<?php

namespace App\Providers;

use App\Console\LocalServeCommand;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if ($this->app->runningInConsole() && $this->app->environment('local')) {
            $this->app->extend(ServeCommand::class, fn () => new LocalServeCommand());
        }
    }

    public function boot(): void
    {
        //
    }
}
