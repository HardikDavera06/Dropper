<?php

namespace SchemaOps\Dropper\Services;

use SchemaOps\Dropper\Inspectors\TableInspector;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use SchemaOps\Dropper\Supports\DatabaseErrorsAnalyzer;
use SchemaOps\Dropper\DataTransferObjects\DropResults;
use SchemaOps\Dropper\Generators\MigrationGenerator;
use Throwable;

class DropTableService
{

    /**
     * database error detector class instance
     * @var DatabaseErrorsAnalyzer;
     */
    protected DatabaseErrorsAnalyzer $databaseErrorsAnalyzer;

    /**
     * database table inspector for getting details of table
     * @var TableInspector;
     */
    protected TableInspector $tableInspector;

    /**
     * Generate table migration
     * @var MigrationGenerator;
     */
    protected MigrationGenerator $migrationGenerator;

    /**
     * Collect results of table migratoins
     * @var MigrationGenerator;
     */
    protected DropResults $result;

    /**
     * Create instance of service
     * @param DatabaseErrorsAnalyzer $databaseErrorsAnalyzer,
     * @param TableInspector $tableInspector,
     * @param MigrationGenerator $migrationGenerator,
     * @param DropResults $result,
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
     * @param array $tables
     * @param array $options
     * @return DropResults
     */
    public function handle(array $tables, array $options = []): DropResults
    {
        foreach ($tables as $table) {
            try {
                if (!Schema::hasTable($table)) {
                    $this->result->addError($table, "`{$table}` table does not exist");
                    continue;
                }

                /**
                 * Add here condition for if have backup options then enable
                 * this funcationlity
                 */
                $TableDefinition = $this->tableInspector->inspect($table);

                if ($options['backup']) {
                    $this->migrationGenerator->generate($TableDefinition, $options['force']);
                }

                Schema::dropIfExists($table);
                $this->result->addSuccess($table, "`{$table}` table dropped successfully");

            } catch (QueryException $e) {
                $this->databaseErrorsAnalyzer->isForeignKeyConstraint($e) ?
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