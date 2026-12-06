<?php

namespace SchemaOps\Dropper;

use Illuminate\Support\ServiceProvider;
use SchemaOps\Dropper\Commands\DropTableCommands;

class DropperServiceProvider extends ServiceProvider
{
    /**
     * Register services
     */
    public function register()
    {
    }

    /**
     * Boot services
     */
    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                DropTableCommands::class
            ]);
        }
    }
}

