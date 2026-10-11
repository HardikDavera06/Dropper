<?php

namespace SchemaOps\Dropper\Services;

use SchemaOps\Dropper\Inspectors\TableInspector;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use SchemaOps\Dropper\Supports\DatabaseErrorsAnalyzer;
use SchemaOps\Dropper\DataTransferObjects\DropResults;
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
     * Create instance of service
     * @param DatabaseErrorsAnalyzer $databaseErrorsAnalyzer
     */
    public function __construct(
        DatabaseErrorsAnalyzer $databaseErrorsAnalyzer,
        TableInspector $tableInspector
    )
    {
        $this->databaseErrorsAnalyzer = $databaseErrorsAnalyzer;
        $this->tableInspector = $tableInspector;
    }


    public function handle(array $tables, array $options = []): DropResults 
    {
        $result = new DropResults();
        foreach ($tables as $table) {
            try {
                if (! Schema::hasTable($table)) {
                    $result->addError($table, "`{$table}` table does not exist");
                    continue;
                }

                /**
                 * Add here condition for if have backup options then enable
                 * this funcationlity
                 */
                $this->tableInspector->inspect($table);


                Schema::dropIfExists($table);
                $result->addSuccess($table, "`{$table}` table dropped successfully");
            } catch (QueryException $e) {
                $this->databaseErrorsAnalyzer->isForeignKeyConstraint($e) ?
                  $result->addError($table, "`{$table}` table referenced by a foreign key constraint in another table.")
                : $result->addError($table, $e->getMessage());
                continue;
            } catch (Throwable $e) {
                $result->addError($table, $e->getMessage());
                continue;
            }
        }

        return $result;
    }
}