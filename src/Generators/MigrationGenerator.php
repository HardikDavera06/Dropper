<?php

namespace SchemaOps\Dropper\Generators;

use SchemaOps\Dropper\Database\MySQL\MySQLColumnType;
use SchemaOps\Dropper\DataTransferObjects\TableDefinition;
use SchemaOps\Dropper\Enum\ColumnTypes;
use SchemaOps\Dropper\Supports\ColumnTypeValidator;
use Illuminate\Support\Facades\DB;

class MigrationGenerator
{
    /**
     * Based on regex identify column data type
     */
    protected ColumnTypeValidator $columnTypeValidator;

    public function __construct(ColumnTypeValidator $columnTypeValidator)
    {
        $this->columnTypeValidator = $columnTypeValidator;
    }

    /**
     * Generate table migration
     * @param TableDefinition $tableDefinition
     * @param bool $force
     * @return void
     */
    public function generate(TableDefinition $tableDefinition, bool $force)
    {
        $stub = file_get_contents(__DIR__ . '/../stubs/restore-migration.stub');

        $this->toggleForeignKeyCehck($stub, $force);

        $stub = str_replace('{{$table}}', $tableDefinition->table, $stub);

        $columns = $this->generateColumns($tableDefinition->columns, $tableDefinition->table);

        $stub = str_replace('{{$column}}', implode("\n            ", $columns), $stub);
    }

    /**
     * Generate column definitions for migration
     * @param array $columns
     * @param string $table
     * @return array
     */
    private function generateColumns(array $columns, string $table = ''): array
    {
        $columnsMetadata = $this->getColumnsMetadata($table);
        $preparedColumns = [];

        foreach ($columns as $column) {
            $name = $column['name'];
            $lowerName = strtolower($name);

            if (! isset($column['extra']) && isset($columnsMetadata[$lowerName]['extra'])) {
                $column['extra'] = $columnsMetadata[$lowerName]['extra'];
            }

            if ((! isset($column['collation']) || empty($column['collation'])) && isset($columnsMetadata[$lowerName]['collation'])) {
                $column['collation'] = $columnsMetadata[$lowerName]['collation'];
            }

            $typeName = strtolower($column['type_name'] ?? '');
            $type = strtolower($column['type'] ?? '');

            // Map to ColumnTypes enum via MySQLColumnType
            $columnType = MySQLColumnType::toColumnType($typeName, $type);

            // Determine migration method based on mapped column type
            $method = $columnType ? $columnType->value : 'string';

            // Build migration column type definition
            $preparedColumns[] = $this->buildColumnDefinition($column, $method, $columnType);
        }

        return $preparedColumns;
    }

    /**
     * Build Blueprint column definition string for a given column.
     * @param array $column
     * @param string $method
     * @param ColumnTypes $columnType
     * @return string
     */
    private function buildColumnDefinition(
        array $column,
        string $method,
        ?ColumnTypes $columnType = null
    ): string {
        $name = $column['name'];
        $type = strtolower($column['type'] ?? '');
        $args = $this->resolveColumnArguments($name, $type, $columnType);

        $definition = "\$table->{$method}(" . implode(', ', $args) . ')';

        // Modifiers
        if (! empty($column['auto_increment'])) {
            $definition .= '->autoIncrement()';
        }

        $isUnsigned = str_contains($type, 'unsigned');
        if ($isUnsigned && ! str_starts_with($method, 'unsigned')) {
            $definition .= '->unsigned()';
        }

        if ($this->hasExplicitCollation($column['collation'] ?? null)) {
            $definition .= "->collation('{$column['collation']}')";
        }

        if (! empty($column['nullable'])) {
            $definition .= '->nullable()';
        }

        if (array_key_exists('default', $column) && $column['default'] !== null) {
            $default = $column['default'];
            $upperDefault = strtoupper(trim((string) $default));

            if (in_array($upperDefault, ['CURRENT_TIMESTAMP', 'CURRENT_TIMESTAMP()', 'NOW()'])) {
                $definition .= '->useCurrent()';
            } elseif (is_numeric($default)) {
                $definition .= "->default({$default})";
            } elseif (is_bool($default)) {
                $definition .= '->default(' . ($default ? 'true' : 'false') . ')';
            } else {
                $definition .= "->default('" . addcslashes((string) $default, "'") . "')";
            }
        }

        if ($this->hasOnUpdateCurrentTimestamp($column['extra'] ?? '')) {
            $definition .= '->useCurrentOnUpdate()';
        }

        if (! empty($column['comment'])) {
            $definition .= "->comment('" . addcslashes($column['comment'], "'") . "')";
        }

        return $definition . ';';
    }

    /**
     * Resolve Blueprint method arguments for a column based on its type.
     * @param string $CurrentColumnName
     * @param string $CurrentColumnType
     * @param ColumnTypes $columnType
     * @return array
     */
    protected function resolveColumnArguments(
        string $CurrentColumnName,
        string $CurrentColumnType,
        ?ColumnTypes $columnType
    ): array {
        $args = ["'{$CurrentColumnName}'"];
        if ($this->columnTypeValidator->isStringOrChar($columnType)) {
            if (preg_match($this->columnTypeValidator::REGEX_STRING_LENGTH, $CurrentColumnType, $matches)) {

                $length = (int) $matches[1];
                if ($columnType === ColumnTypes::CHAR || $length !== 255) {
                    $args[] = $length;
                }
            }
        } elseif ($this->columnTypeValidator->isDecimal($columnType)) {
            if (preg_match($this->columnTypeValidator::REGEX_DECIMAL, $CurrentColumnType, $matches)) {
                $args[] = (int) $matches[1];
                if (isset($matches[2]) && $matches[2] !== '') {
                    $args[] = (int) $matches[2];
                }
            }
        } elseif ($this->columnTypeValidator->isFloatOrDouble($columnType)) {
            if (preg_match($this->columnTypeValidator::REGEX_FLOAT_DOUBLE, $CurrentColumnType, $matches)) {
                $args[] = (int) $matches[1];
                $args[] = (int) $matches[2];
            }
        } elseif ($this->columnTypeValidator->isEnumOrSet($columnType)) {
            if (preg_match($this->columnTypeValidator::REGEX_ENUM_SET, $CurrentColumnType, $matches)) {
                preg_match_all($this->columnTypeValidator::REGEX_QUOTED_VALUES, $matches[1], $enumMatches);
                $values = $enumMatches[1] ?? [];
                $args[] = '[' . implode(', ', array_map(fn($v) => "'" . addcslashes($v, "'") . "'", $values)) . ']';
            }
        }

        return $args;
    }

    /**
     * Check if a column has an explicit collation that should be added to migration.
     * @param string $collation
     * @return bool
     */
    protected function hasExplicitCollation(?string $collation): bool
    {
        return $this->columnTypeValidator->hasExplicitCollation($collation);
    }

    /**
     * Check if a column's extra attribute has 'on update CURRENT_TIMESTAMP'.
     * @param string $extra
     * @return bool
     */
    protected function hasOnUpdateCurrentTimestamp(?string $extra): bool
    {
        return $this->columnTypeValidator->hasOnUpdateCurrentTimestamp($extra);
    }

    /**
     * Get columns extra attributes and collation from information_schema.COLUMNS.
     *
     * @return array<string, array{extra: string, collation: string|null}>
     */
    protected function getColumnsMetadata(string $table): array
    {
        if (empty($table)) {
            return [];
        }

        try {
            $results = DB::select('
                SELECT COLUMN_NAME, EXTRA, COLLATION_NAME
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = ?
            ', [$table]);

            $metadata = [];
            foreach ($results as $row) {
                $columnName = strtolower($row->COLUMN_NAME ?? '');
                $metadata[$columnName] = [
                    'extra' => $row->EXTRA ?? '',
                    'collation' => $row->COLLATION_NAME ?? null,
                ];
            }

            return $metadata;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Toggle foreign key check constraint
     * @param string $stub
     * @param bool $force
     * @return void
     */
    private function toggleForeignKeyCehck(string &$stub, bool $force)
    {
        $disable = $force ? 'Schema::disableForeignKeyConstraints()' : '';
        $enable = $force ? 'Schema::enableForeignKeyConstraints()' : '';

        $stub = str_replace(['{{$foreignKeyCheckDisable}}', '{{$foreignKeyCheckEnable}}'], [$disable, $enable], $stub);
    }
}
