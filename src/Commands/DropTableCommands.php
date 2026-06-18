<?php

namespace SchemaOps\Dropper\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class DropTableCommands extends Command
{
    /** Signature */
    protected $signature = "drop:table {table}";
    protected $description = "Drop database table";

    public function handle()
    {
        $table = $this->argument('table');

        if (!Schema::hasTable($table)) {
            $this->error("Table {$table} does not exists");
            return 1;
        }

        Schema::dropIfExists("{$table}");
    }
}