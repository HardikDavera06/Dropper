<?php

namespace SchemaOps\Dropper\Services;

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

        foreach ($tables as $table) {
            try {
                if (! Schema::hasTable($table)) {
                    $this->result->addError($table, "`{$table}` table does not exist");

                    continue;
                }

                $tableDefinition = ! empty($options['backup'])
                    ? $this->tableInspector->inspect($table)
                    : null;

                Schema::dropIfExists($table);
                $this->result->addSuccess($table, "`{$table}` table dropped successfully");

                if ($tableDefinition !== null) {
                    $this->migrationGenerator->generate(
                        $tableDefinition,
                        (bool) ($options['force'] ?? false),
                        $this->result
                    );
                }

            } catch (QueryException $e) {
                $this->databaseErrorsAnalyzer->isForeignKeyConstraintError($e) ?
                    $this->result->addError($table, "`{$table}` table referenced by a foreign key constraint in another table.")
                    : $this->result->addError($table, $e->getMessage());

                continue;

            } catch (Throwable $e) {
                $this->result->addError($table, $e->getMessage());

                continue;

            }
        }

        return $this->result;
    }
}
