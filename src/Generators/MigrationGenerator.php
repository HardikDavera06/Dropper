<?php

namespace SchemaOps\Dropper\Generators;

use SchemaOps\Dropper\DataTransferObjects\TableDefinition;
use SchemaOps\Dropper\Supports\ColumnTypeValidator;

class MigrationGenerator
{
    /**
     * Default MySQL collation.
     */
    public const DEFAULT_COLLATION = ColumnTypeValidator::DEFAULT_COLLATION;

    /**
     * Column generator instance.
     */
    protected Column $column;

    /**
     * Index generator instance.
     */
    protected Index $index;

    /**
     * Create a new MigrationGenerator instance.
     *
     * @param  Column  $column  Generator for migration columns.
     * @param  Index  $index  Generator for migration indexes.
     */
    public function __construct(Column $column, Index $index)
    {
        $this->column = $column;
        $this->index = $index;
    }

    /**
     * Generate table migration.
     *
     * @param  TableDefinition  $tableDefinition  Table schema definition including table name, columns, indexes, and options.
     * @param  bool  $force  Whether to disable foreign key checks during migration creation.
     */
    public function generate(TableDefinition $tableDefinition, bool $force): void
    {
        $stub = file_get_contents(__DIR__ . '/../stubs/restore-migration.stub');

        $this->toggleForeignKeyCheck($stub, $force);

        $stub = str_replace('{{$table}}', $tableDefinition->table, $stub);

        $columns = $this->column->generate(
            $tableDefinition->columns,
            $tableDefinition->table,
            $tableDefinition->indexes
        );

        $stub = str_replace('{{$column}}', implode("\n            ", $columns), $stub);

        $indexes = $this->index->generate($tableDefinition->indexes);
        $stub = str_replace('{{$indexes}}', implode("\n            ", $indexes), $stub);

    }

    /**
     * Forwarder to Column::generate for backward compatibility.
     *
     * @param  array<int, array<string, mixed>>  $columns  
     * @param  string  $table  
     * @param  array<int, array<string, mixed>>  $indexes 
     * @return array<int, string>
     */
    public function generateColumns(
        array $columns,
        string $table = '',
        array $indexes = []
    ): array {
        return $this->column->generate($columns, $table, $indexes);
    }

    /**
     * Toggle foreign key check constraint.
     *
     * @param  string  $stub  Migration stub content passed by reference.
     * @param  bool  $force  Whether to disable foreign key checks during migration creation.
     */
    protected function toggleForeignKeyCheck(string &$stub, bool $force): void
    {
        $disable = $force ? 'Schema::disableForeignKeyConstraints()' : '';
        $enable = $force ? 'Schema::enableForeignKeyConstraints()' : '';

        $stub = str_replace(['{{$foreignKeyCheckDisable}}', '{{$foreignKeyCheckEnable}}'], [$disable, $enable], $stub);
    }
}
