<?php

namespace SchemaOps\Dropper\Generators;

use SchemaOps\Dropper\Database\MySQL\MySQLColumnType;
use SchemaOps\Dropper\Enum\ColumnTypes;
use SchemaOps\Dropper\Supports\ColumnTypeValidator;
use Illuminate\Support\Facades\DB;

class Column
{
    /**
     * Default MySQL collation.
     */
    public const DEFAULT_COLLATION = ColumnTypeValidator::DEFAULT_COLLATION;

    /**
     * Column type validator instance.
     */
    protected ColumnTypeValidator $columnTypeValidator;

    /**
     * Index helper instance.
     */
    protected Index $index;

    /**
     * Create a new Column generator instance.
     *  
     * @param  ColumnTypeValidator  $columnTypeValidator 
     * @param  Index|null  $index 
     */
    public function __construct(
        ColumnTypeValidator $columnTypeValidator,
        ?Index $index = null
    ) {
        $this->columnTypeValidator = $columnTypeValidator;
        $this->index = $index ?? new Index;
    }

    /**
     * Generate column definitions for migration.
     *
     * @param  array<int, array<string, mixed>>  $columns
     * @param  string  $table
     * @param  array<int, array<string, mixed>>  $indexes
     * @param  array<int, array<string, mixed>>  $foreignKeys  Used to skip FK-backing indexes.
     * @return array<int, string>
     */
    public function generate(
        array $columns,
        string $table = '',
        array $indexes = [],
        array $foreignKeys = []
    ): array {
        $columnsMetadata = $this->getColumnsMetadata($table);
        $preparedColumns = [];

        // Build a set of FK-backing index names so single-column index detection skips them.
        $fkIndexNames = $this->buildForeignKeyIndexNames($foreignKeys);

        foreach ($columns as $column) {

            $name = $column['name'];
            $lowerName = strtolower($name);

            if (!isset($column['extra']) && isset($columnsMetadata[$lowerName]['extra'])) {
                $column['extra'] = $columnsMetadata[$lowerName]['extra'];
            }

            if (
                (!isset($column['collation']) || empty($column['collation'])) &&
                isset($columnsMetadata[$lowerName]['collation'])
            ) {
                $column['collation'] = $columnsMetadata[$lowerName]['collation'];
            }

            $typeName = strtolower($column['type_name'] ?? '');
            $type = strtolower($column['type'] ?? '');
            $isAutoIncrement = !empty($column['auto_increment']);

            // Map to ColumnTypes enum via MySQLColumnType
            $columnType = MySQLColumnType::toColumnType($typeName, $type);

            // ── boolean: MySQL stores boolean as tinyint(1) ──────────────────
            if ($columnType === ColumnTypes::TINY_INTEGER && preg_match('/tinyint\s*\(1\)/i', $type)) {
                $columnType = ColumnTypes::BOOLEAN;
            }

            // Check if column is a single primary key (alone, not composite)
            $isSinglePrimary = $this->index->isSinglePrimaryKey($name, $indexes);

            // If single primary key with auto_increment, map to built-in increment method
            if ($isSinglePrimary && $isAutoIncrement && $columnType !== null) {
                $incrementType = $this->toIncrementType($columnType);
                if ($incrementType !== null) {
                    $columnType = $incrementType;
                }
            }

            // Filter indexes so FK-backing single-column indexes don't get emitted inline.
            $filteredIndexes = array_filter(
                $indexes,
                fn($idx) => empty($fkIndexNames[$idx['name'] ?? ''])
            );
            $filteredIndexes = array_values($filteredIndexes);

            // Check if column has single-column unique index
            $isSingleUnique = $this->index->isSingleUnique($name, $filteredIndexes);

            // Check if column has single-column regular index
            $isSingleIndex = $this->index->isSingleIndex($name, $filteredIndexes);

            // Check if column has single-column fulltext index
            $isSingleFulltext = $this->index->isSingleFulltext($name, $indexes);

            // Check if column has single-column spatial index
            $isSingleSpatial = $this->index->isSingleSpatial($name, $indexes);

            // Determine migration method based on mapped column type
            $method = $columnType ? $columnType->value : 'string';

            // Build migration column type definition
            $preparedColumns[] = $this->buildColumnDefinition(
                $column,
                $method,
                $columnType,
                $isSinglePrimary,
                $isSingleUnique,
                $isSingleIndex,
                $isSingleFulltext,
                $isSingleSpatial
            );
        }

        return $preparedColumns;
    }

    /**
     * Backward-compatibility alias for generate().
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
        return $this->generate($columns, $table, $indexes);
    }

    /**
     * Build Blueprint column definition string for a given column.
     *
     * @param  array<string, mixed>  $column  
     * @param  string  $method  
     * @param  ColumnTypes|null  $columnType 
     * @param  bool  $isPrimary 
     * @param  bool  $isUnique  
     * @param  bool  $isIndex
     * @param  bool  $isFulltext
     * @param  bool  $isSpatial
     * @return string
     */
    protected function buildColumnDefinition(
        array $column,
        string $method,
        ?ColumnTypes $columnType = null,
        bool $isPrimary = false,
        bool $isUnique = false,
        bool $isIndex = false,
        bool $isFulltext = false,
        bool $isSpatial = false
    ): string {
        $name = $column['name'];
        $type = strtolower($column['type'] ?? '');
        $isIncrement = $this->isIncrement($columnType);
        $args = $this->resolveColumnArguments($name, $type, $columnType);

        $definition = "\$table->{$method}(" . implode(', ', $args) . ')';

        // Modifiers
        // Increment methods (bigIncrements, increments, etc.) are already auto-incrementing primary keys
        if (!$isIncrement && !empty($column['auto_increment'])) {
            $definition .= '->autoIncrement()';
        }

        $isUnsigned = str_contains($type, 'unsigned');
        if (!$isIncrement && $isUnsigned && !str_starts_with($method, 'unsigned')) {
            $definition .= '->unsigned()';
        }

        if ($this->hasExplicitCollation($column['collation'] ?? null)) {
            $definition .= "->collation('{$column['collation']}')";
        }

        // Single primary key without auto-increment uses explicit ->primary()
        if (!$isIncrement && $isPrimary) {
            $definition .= '->primary()';
        }

        // Single unique key uses explicit ->unique()
        if ($isUnique) {
            $definition .= '->unique()';
        }

        // Single regular index uses explicit ->index()
        if ($isIndex) {
            $definition .= '->index()';
        }

        // Single fulltext index uses explicit ->fullText()
        if ($isFulltext) {
            $definition .= '->fullText()';
        }

        // Single spatial index uses explicit ->spatialIndex()
        if ($isSpatial) {
            $definition .= '->spatialIndex()';
        }

        if (!empty($column['nullable'])) {
            $definition .= '->nullable()';
        }

        if (
            array_key_exists('default', $column) &&
            $column['default'] !== null &&
            $column['default'] != 'NULL'
        ) {
            $default = $column['default'];
            $upperDefault = strtoupper(trim((string) $default));

            if (
                in_array(
                    $upperDefault,
                    ['CURRENT_TIMESTAMP', 'CURRENT_TIMESTAMP()', 'NOW()'],
                    true
                )
            ) {
                $definition .= '->useCurrent()';
            } elseif (is_numeric($default)) {
                $definition .= "->default({$default})";
            } elseif (is_bool($default)) {
                $definition .= '->default(' . ($default ? 'true' : 'false') . ')';
            } else {
                $defaultString = (string) $default;
                if (strlen($defaultString) >= 2 && str_starts_with($defaultString, "'") && str_ends_with($defaultString, "'")) {
                    $defaultString = substr($defaultString, 1, -1);
                    $defaultString = str_replace(["''", "\\'"], "'", $defaultString);
                }
                $definition .= "->default('" . addcslashes($defaultString, "'") . "')";
            }
        }

        $extra = is_string($column['extra'] ?? null) ? $column['extra'] : null;
        if ($this->hasOnUpdateCurrentTimestamp($extra)) {
            $definition .= '->useCurrentOnUpdate()';
        }

        if (!empty($column['comment'])) {
            $definition .= "->comment('" . addcslashes($column['comment'], "'") . "')";
        }

        return $definition . ';';
    }

    /**
     * Resolve Blueprint method arguments for a column based on its type.
     *
     * @param  string  $columnName  The column name in the database.
     * @param  string  $columnTypeDeclaration  Full column SQL type declaration (e.g., varchar(255), decimal(10, 2)).
     * @param  ColumnTypes|null  $columnType  Enum instance representing the column type.
     * @return array<int, mixed> List of arguments to pass to the Blueprint column method.
     */
    protected function resolveColumnArguments(
        string $columnName,
        string $columnTypeDeclaration,
        ?ColumnTypes $columnType
    ): array {
        $args = ["'{$columnName}'"];

        if ($this->columnTypeValidator->isStringOrChar($columnType)) {
            if (preg_match($this->columnTypeValidator::REGEX_STRING_LENGTH, $columnTypeDeclaration, $matches)) {
                $length = (int) $matches[1];
                if ($columnType === ColumnTypes::CHAR || $length !== 255) {
                    $args[] = $length;
                }
            }
        } elseif ($this->columnTypeValidator->isDecimal($columnType)) {
            if (preg_match($this->columnTypeValidator::REGEX_DECIMAL, $columnTypeDeclaration, $matches)) {
                $args[] = (int) $matches[1];
                if (isset($matches[2]) && $matches[2] !== '') {
                    $args[] = (int) $matches[2];
                }
            }
        } elseif ($this->columnTypeValidator->isFloatOrDouble($columnType)) {
            if (preg_match($this->columnTypeValidator::REGEX_FLOAT_DOUBLE, $columnTypeDeclaration, $matches)) {
                $args[] = (int) $matches[1];
                $args[] = (int) $matches[2];
            }
        } elseif ($this->columnTypeValidator->isEnumOrSet($columnType)) {
            if (preg_match($this->columnTypeValidator::REGEX_ENUM_SET, $columnTypeDeclaration, $matches)) {
                // MySQL may use either '' or \' to escape single quotes inside values.
                preg_match_all($this->columnTypeValidator::REGEX_QUOTED_VALUES, $matches[1], $enumMatches);
                $values = $enumMatches[1] ?? [];
                // Unescape SQL doubled-quote and backslash-escaped quotes: '' or \' → '
                $values = array_map(fn($v) => str_replace(["''", "\\'"], "'", $v), $values);
                $args[] = '[' . implode(', ', array_map(fn($v) => "'" . addcslashes($v, "'") . "'", $values)) . ']';
            }
        }

        return $args;
    }

    /**
     * Build a lookup of index names that back a foreign key constraint.
     *
     * @param  array<int, array<string, mixed>>  $foreignKeys
     * @return array<string, true>
     */
    protected function buildForeignKeyIndexNames(array $foreignKeys): array
    {
        $names = [];
        foreach ($foreignKeys as $fk) {
            $fkName = $fk['name'] ?? '';
            if (!empty($fkName)) {
                $names[$fkName] = true;
            }
        }
        return $names;
    }

    /**
     * Check if a column has an explicit collation that should be added to migration.
     *
     * @param  string|null  $collation 
     * @return bool 
     */
    protected function hasExplicitCollation(?string $collation): bool
    {
        return $this->columnTypeValidator->hasExplicitCollation($collation);
    }

    /**
     * Check if a column's extra attribute has 'on update CURRENT_TIMESTAMP'.
     *
     * @param  string|null  $extra 
     * @return bool 
     */
    protected function hasOnUpdateCurrentTimestamp(?string $extra): bool
    {
        return $this->columnTypeValidator->hasOnUpdateCurrentTimestamp($extra);
    }

    /**
     * Check if a column type is an auto-incrementing primary key type.
     *
     * @param  ColumnTypes|null  $columnType 
     * @return bool 
     */
    protected function isIncrement(?ColumnTypes $columnType): bool
    {
        return $this->columnTypeValidator->isIncrement($columnType);
    }

    /**
     * Convert an unsigned integer column type to its respective increment type.
     *
     * @param  ColumnTypes  $columnType  
     * @return ColumnTypes|null 
     */
    protected function toIncrementType(ColumnTypes $columnType): ?ColumnTypes
    {
        return $this->columnTypeValidator->toIncrementType($columnType);
    }

    /**
     * Get columns extra attributes and collation from information_schema.COLUMNS.
     *
     * @param  string  $table  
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
     * Get columns extra attributes from information_schema.COLUMNS.
     *
     * @param  string  $table 
     * @return array<string, string> 
     */
    protected function getColumnsExtra(string $table): array
    {
        $metadata = $this->getColumnsMetadata($table);
        $extraMap = [];

        foreach ($metadata as $column => $data) {
            $extraMap[$column] = $data['extra'];
        }

        return $extraMap;
    }
}
