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
        $this->commands([
            DropTableCommands::class
        ]);
    }

    /**
     * Boot services
     */
    public function boot()
    {
    }
}

