<?php

namespace SchemaOps\Dropper\Services;

use Illuminate\Support\Facades\DB;
use SchemaOps\Dropper\DataTransferObjects\DropResults;
use SchemaOps\Dropper\Generators\MigrationGenerator;
use SchemaOps\Dropper\Inspectors\TableInspector;
use SchemaOps\Dropper\Supports\DatabaseErrorsAnalyzer;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use Throwable;

class DropTableService
{
    /**
     * database error detector class instance
     *
     * @var DatabaseErrorsAnalyzer;
     */
    protected DatabaseErrorsAnalyzer $databaseErrorsAnalyzer;

    /**
     * database table inspector for getting details of table
     *
     * @var TableInspector;
     */
    protected TableInspector $tableInspector;

    /**
     * Generate table migration
     *
     * @var MigrationGenerator;
     */
    protected MigrationGenerator $migrationGenerator;

    /**
     * Collect results of table migratoins
     *
     * @var MigrationGenerator;
     */
    protected DropResults $result;

    /**
     * Create instance of service
     */
    public function __construct(
        DatabaseErrorsAnalyzer $databaseErrorsAnalyzer,
        TableInspector $tableInspector,
        MigrationGenerator $migrationGenerator,
        DropResults $result
    ) {
        $this->databaseErrorsAnalyzer = $databaseErrorsAnalyzer;
        $this->tableInspector = $tableInspector;
        $this->migrationGenerator = $migrationGenerator;
        $this->result = $result;
    }

    /**
     * Handle tables operation and migrations generation
     */
    public function handle(array $tables, array $options = []): DropResults
    {
        $this->result = new DropResults();
        $migrations = [];

        foreach ($tables as $table) {
            try {
                if (! Schema::hasTable($table)) {
                    $this->result->addError("`{$table}` table does not exist", $table);

                    continue;
                }

                $tableDefinition = ! empty($options['backup'])
                    ? $this->tableInspector->inspect($table)
                    : null;

                Schema::dropIfExists($table);
                $this->result->addSuccess($table, "`{$table}` table dropped successfully");

                if ($tableDefinition !== null) {
                    $migrationName = $this->migrationGenerator->generate(
                        $tableDefinition,
                        (bool) ($options['force'] ?? false),
                        $this->result
                    );

                    $migrations[] = [
                        'migration' => $migrationName,
                        'table' => $table,
                    ];
                }
            } catch (QueryException $e) {
                $this->databaseErrorsAnalyzer->isForeignKeyConstraintError($e)
                    ? $this->result->addError("`{$table}` table referenced by a foreign key constraint in another table.", $table)
                    : $this->result->addError($e->getMessage(), $table);
                
                continue;

            } catch (Throwable $e) {
                $this->result->addError($e->getMessage(), $table);
                continue;

            }
        }

        if ($migrations === []) {
            return $this->result;
        }

        try {
            if (! Schema::hasTable('migrations')) {
                $this->result->addError(
                    "The migrations table was not found for batch logging."
                );

                return $this->result;
            }

            $latestBatch = DB::table('migrations')->max('batch');
            $nextBatch = ($latestBatch ?? 0) + 1;

            $migrationRows = array_map(
                fn (array $migration) => [
                    'migration' => $migration['migration'],
                    'batch' => $nextBatch,
                ],
                $migrations
            );

            DB::table('migrations')->insert($migrationRows);

            foreach ($migrations as $migration) {
                $this->result->addSuccess(
                    $migration['table'],
                    "Migration {$migration['migration']} logged with batch {$nextBatch}"
                );
            }

        } catch (Throwable $e) {
            $this->result->addError(
                $e->getMessage()
            );
        }

        return $this->result;
    }
}
