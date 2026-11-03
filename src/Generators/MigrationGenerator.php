<?php

namespace SchemaOps\Dropper\Generators;

use SchemaOps\Dropper\Database\MySQL\MySQLColumnType;
use SchemaOps\Dropper\DataTransferObjects\TableDefinition;
use SchemaOps\Dropper\Enum\ColumnTypes;

class MigrationGenerator
{
    /**
     * Generate table migration
     *
     * @return void
     */
    public function generate(TableDefinition $tableDefinition, bool $force)
    {
        $stub = file_get_contents(__DIR__.'/../stubs/restore-migration.stub');

        $this->toggleForeignKeyCehck($stub, $force);

        $stub = str_replace('{{$table}}', $tableDefinition->table, $stub);

        // dd($tableDefinition->columns, $tableDefinition->indexes, $tableDefinition->foreignKeys);
        $columns = $this->generateColumns($tableDefinition->columns);

        $stub = str_replace('{{$column}}', implode("\n            ", $columns), $stub);
    }

    /**
     * Generate column definitions for migration
     */
    private function generateColumns(array $columns): array
    {
        $preparedColumns = [];

        foreach ($columns as $column) {
            $name = $column['name'];
            $typeName = strtolower($column['type_name'] ?? '');
            $type = strtolower($column['type'] ?? '');

            // Check if column has unsigned attribute
            $isUnsigned = str_contains($type, 'unsigned');

            // Map based on column type and type_name using MySQLColumnType
            $mapKey = $typeName;

            if ($isUnsigned) {
                $mapKey = match ($typeName) {
                    'bigint' => 'unsigned_big',
                    'int', 'integer' => 'unsigned_int',
                    'smallint' => 'unsigned_smallint',
                    'tinyint' => 'unsigned_tinyint',
                    'mediumint' => 'unsigned_mediumint',
                    default => $typeName,
                };
            }

            // Map to ColumnTypes enum via MySQLColumnType
            $columnType = MySQLColumnType::get($mapKey) ?? MySQLColumnType::toColumnType($typeName, $type);

            // Determine migration method based on mapped column type
            $method = $columnType ? $columnType->value : ($mapKey ?: 'string');

            // Build migration column type definition
            $preparedColumns[] = $this->buildColumnDefinition($column, $method, $columnType);
        }

        return $preparedColumns;
    }

    /**
     * Build Blueprint column definition string for a given column.
     */
    private function buildColumnDefinition(array $column, string $method, ?ColumnTypes $columnType = null): string
    {
        $name = $column['name'];
        $type = strtolower($column['type'] ?? '');
        $args = ["'{$name}'"];

        // Handle arguments for specific column types
        if ($columnType === ColumnTypes::STRING || $columnType === ColumnTypes::CHAR) {
            if (preg_match('/(?:varchar|char)\((\d+)\)/i', $type, $matches)) {
                $length = (int) $matches[1];
                if ($columnType === ColumnTypes::CHAR || $length !== 255) {
                    $args[] = $length;
                }
            }
        } elseif ($columnType === ColumnTypes::DECIMAL) {
            if (preg_match('/decimal\((\d+),\s*(\d+)\)/i', $type, $matches)) {
                $args[] = (int) $matches[1];
                $args[] = (int) $matches[2];
            } elseif (preg_match('/decimal\((\d+)\)/i', $type, $matches)) {
                $args[] = (int) $matches[1];
            }
        } elseif ($columnType === ColumnTypes::FLOAT || $columnType === ColumnTypes::DOUBLE) {
            if (preg_match('/(?:float|double)\((\d+),\s*(\d+)\)/i', $type, $matches)) {
                $args[] = (int) $matches[1];
                $args[] = (int) $matches[2];
            }
        } elseif ($columnType === ColumnTypes::ENUM || $columnType === ColumnTypes::SET) {
            if (preg_match('/^(?:enum|set)\((.*)\)$/is', $type, $matches)) {
                preg_match_all("/'((?:\\\\.|[^'])*)'/", $matches[1], $enumMatches);
                $values = $enumMatches[1] ?? [];
                $formattedValues = '['.implode(', ', array_map(fn ($v) => "'".addcslashes($v, "'")."'", $values)).']';
                $args[] = $formattedValues;
            }
        }

        $definition = "\$table->{$method}(".implode(', ', $args).')';

        // Modifiers
        if (! empty($column['auto_increment'])) {
            $definition .= '->autoIncrement()';
        }

        $isUnsigned = str_contains($type, 'unsigned');
        if ($isUnsigned && ! str_starts_with($method, 'unsigned')) {
            $definition .= '->unsigned()';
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
                $definition .= '->default('.($default ? 'true' : 'false').')';
            } else {
                $definition .= "->default('".addcslashes((string) $default, "'")."')";
            }
        }

        if (! empty($column['comment'])) {
            $definition .= "->comment('".addcslashes($column['comment'], "'")."')";
        }

        return $definition.';';
    }

    private function toggleForeignKeyCehck(string &$stub, bool $force)
    {
        $disable = $force ? 'Schema::disableForeignKeyConstraints()' : '';
        $enable = $force ? 'Schema::enableForeignKeyConstraints()' : '';

        $stub = str_replace(['{{$foreignKeyCheckDisable}}', '{{$foreignKeyCheckEnable}}'], [$disable, $enable], $stub);
    }
}
