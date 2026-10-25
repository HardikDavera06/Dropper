<?php

namespace SchemaOps\Dropper\Generators;

use SchemaOps\Dropper\DataTransferObjects\TableDefinition;

class MigrationGenerator
{
    /**
     * Generate table migration
     * @param TableDefinition $tableDefinition
     * @return void
     */
    public function generate(TableDefinition $tableDefinition, bool $force)
    {
        $stub = file_get_contents(__DIR__ . '/../stubs/restore-migration.stub');

        $stub = str_replace('{{$table}}', $tableDefinition->table, $stub);
        $this->generateColumns($tableDefinition->columns);
    }

    /**
     * 
     * @param array $columns
     * @return void
     */
    private function generateColumns(array $columns)
    {
        $preparedColumns = [];
        foreach ($columns as $column) {
            $name = $column['name'];

            $autoIncrement = !!$column['auto_increment'];

            if ($autoIncrement) {
                array_push(
                    $preparedColumns,
                    "\$table->bigIncrements('{$name}')"
                );
            }
        }
    }
}