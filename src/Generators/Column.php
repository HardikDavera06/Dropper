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
     * @return array<int, string> 
     */
    public function generate(
        array $columns,
        string $table = '',
        array $indexes = []
    ): array {
        $columnsMetadata = $this->getColumnsMetadata($table);
        $preparedColumns = [];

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

            // Check if column is a single primary key (alone, not composite)
            $isSinglePrimary = $this->index->isSinglePrimaryKey($name, $indexes);

            // If single primary key with auto_increment, map to built-in increment method
            if ($isSinglePrimary && $isAutoIncrement && $columnType !== null) {
                $incrementType = $this->toIncrementType($columnType);
                if ($incrementType !== null) {
                    $columnType = $incrementType;
                }
            }

            // Check if column has single-column unique index
            $isSingleUnique = $this->index->isSingleUnique($name, $indexes);

            // Check if column has single-column regular index
            $isSingleIndex = $this->index->isSingleIndex($name, $indexes);

            // Determine migration method based on mapped column type
            $method = $columnType ? $columnType->value : 'string';

            // Build migration column type definition
            $preparedColumns[] = $this->buildColumnDefinition(
                $column,
                $method,
                $columnType,
                $isSinglePrimary,
                $isSingleUnique,
                $isSingleIndex
            );
        }

        return $preparedColumns;
    }

    /**
     * Backward-compatibility alias for generate().
     *
     * @param  array<int, array<string, mixed>>  $columns  Array of raw column metadata from database inspection.
     * @param  string  $table  Table name used to query extra column metadata from information_schema.
     * @param  array<int, array<string, mixed>>  $indexes  Array of table index definitions to detect primary, unique, and index keys.
     * @return array<int, string> List of Blueprint column definition strings for migration.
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
     * @param  array<string, mixed>  $column  Column attributes including name, type, collation, default, etc.
     * @param  string  $method  Laravel migration method name (e.g., string, bigIncrements, unsignedBigInteger).
     * @param  ColumnTypes|null  $columnType  Enum representation of the column type, or null if unmapped.
     * @param  bool  $isPrimary  Whether this column is a standalone primary key.
     * @param  bool  $isUnique  Whether this column has a single-column unique index.
     * @param  bool  $isIndex  Whether this column has a single-column regular index.
     * @return string Complete Laravel Blueprint column definition statement.
     */
    protected function buildColumnDefinition(
        array $column,
        string $method,
        ?ColumnTypes $columnType = null,
        bool $isPrimary = false,
        bool $isUnique = false,
        bool $isIndex = false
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
        if ($isPrimary) {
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
                $definition .= "->default('" . addcslashes((string) $default, "'") . "')";
            }
        }

        if ($this->hasOnUpdateCurrentTimestamp($column['extra'] ?? '')) {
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
                preg_match_all($this->columnTypeValidator::REGEX_QUOTED_VALUES, $matches[1], $enumMatches);
                $values = $enumMatches[1] ?? [];
                $args[] = '[' . implode(', ', array_map(fn($v) => "'" . addcslashes($v, "'") . "'", $values)) . ']';
            }
        }

        return $args;
    }

    /**
     * Check if a column has an explicit collation that should be added to migration.
     *
     * @param  string|null  $collation  Collation name to inspect (e.g., latin1_swedish_ci).
     * @return bool True if collation differs from the default collation, false otherwise.
     */
    protected function hasExplicitCollation(?string $collation): bool
    {
        return $this->columnTypeValidator->hasExplicitCollation($collation);
    }

    /**
     * Check if a column's extra attribute has 'on update CURRENT_TIMESTAMP'.
     *
     * @param  string|null  $extra  Raw EXTRA attribute value from information_schema.COLUMNS.
     * @return bool True if the attribute specifies updating to current timestamp, false otherwise.
     */
    protected function hasOnUpdateCurrentTimestamp(?string $extra): bool
    {
        return $this->columnTypeValidator->hasOnUpdateCurrentTimestamp($extra);
    }

    /**
     * Check if a column type is an auto-incrementing primary key type.
     *
     * @param  ColumnTypes|null  $columnType  Column type enum instance to check.
     * @return bool True if the type represents an auto-incrementing key, false otherwise.
     */
    protected function isIncrement(?ColumnTypes $columnType): bool
    {
        return $this->columnTypeValidator->isIncrement($columnType);
    }

    /**
     * Convert an unsigned integer column type to its respective increment type.
     *
     * @param  ColumnTypes  $columnType  Unsigned integer column type to convert.
     * @return ColumnTypes|null Corresponding increment column type, or null if not convertible.
     */
    protected function toIncrementType(ColumnTypes $columnType): ?ColumnTypes
    {
        return $this->columnTypeValidator->toIncrementType($columnType);
    }

    /**
     * Get columns extra attributes and collation from information_schema.COLUMNS.
     *
     * @param  string  $table  Table name to query metadata for.
     * @return array<string, array{extra: string, collation: string|null}> Map of column name to metadata attributes.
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
     * @param  string  $table  Table name to query extra attributes for.
     * @return array<string, string> Map of column name to EXTRA attribute string.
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
