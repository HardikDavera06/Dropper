<?php

namespace SchemaOps\Dropper\Commands;

use Illuminate\Console\Command;
use SchemaOps\Dropper\Services\DropTableService;
use Illuminate\Support\Facades\Schema;
use SchemaOps\Dropper\Traits\ConsoleHelpers;

class DropTableCommands extends Command
{
    use ConsoleHelpers;

    /** Signature */
    protected $signature = "drop:table 
            {table*  : Tables name}
            {--force : Disable foreign key check before drop tables}
            {--backup : Generate migrations of dropped tables}
    ";
    protected $description = "Drop database tables | auto generate dropped tables migrations";

    /**
     * dropTableService service instance
     * @var DropTableService;
     */ 
    protected DropTableService $dropTableService;

    /**
     * Create a new command instance
     * @param DropTableService $dropTableService
     */
    public function __construct(DropTableService $dropTableService)
    {
        parent::__construct();
        $this->dropTableService = $dropTableService;
    }

    public function handle()
    {
        try {
            if ($this->option('force')) {
                Schema::disableForeignKeyConstraints();
            }

            $tables = collect($this->argument('table'))
                ->flatMap(fn ($table) => explode(',', $table))
                ->map(fn ($table) => trim($table))
                ->filter()
                ->values()
                ->all();

            $result = $this->dropTableService->handle(
                $tables,
                [
                    'backup' => $this->option('backup'),
                    'force' => $this->option('force')
                ]
            );

            if ($result->hasErrors()) {
                foreach ($result->errors() as $errorMessage) {
                    if (! empty($errorMessage->table)) {
                        $this->displayDropTableFailure($errorMessage->table);
                    }
                    $this->components->error($errorMessage->message);
                }
            }

            if ($result->hasSucesses()) {
                foreach ($result->successes() as $successMessage) {
                    $this->components->success($successMessage->message);
                }
            }
        } finally {
            if ($this->option('force')) {
                Schema::enableForeignKeyConstraints();
            }
        }

        return $result->hasErrors() ? Command::FAILURE : Command::SUCCESS;
    }
}