<?php

namespace SchemaOps\Dropper\Generators;

class Index
{
    /**
     * Generate composite index definitions for migration (composite primary, composite unique, composite index).
     *
     * @param  array<int, array<string, mixed>>  $indexes  
     * @return array<int, string>
     */
    public function generate(array $indexes): array
    {
        $definitions = [];

        // 1. Composite primary, unique and regular indexes
        foreach ($indexes as $index) {
            $columns = (array) ($index['columns'] ?? []);

            // Only composite indexes are generated at table level
            if (count($columns) <= 1) {
                continue;
            }

            $formattedColumns = "['" . implode("', '", $columns) . "']";
            $name = $index['name'] ?? '';

            if ($this->isUnique($index)) {
                if (!empty($name)) {
                    $definitions[] = "\$table->unique({$formattedColumns}, '{$name}');";
                }
            } elseif ($this->isIndex($index)) {
                if (!empty($name)) {
                    $definitions[] = "\$table->index({$formattedColumns}, '{$name}');";
                }
            } elseif ($this->isPrimary($index)) {
                if (!empty($name)) {
                    $definitions[] = "\$table->primary({$formattedColumns}, '{$name}');";
                }
            }
        }

        return $definitions;
    }

    /**
     * Check if a given index definition is a primary key.
     *
     * @param  array<string, mixed>  $index 
     * @return bool 
     */
    public function isPrimary(array $index): bool
    {
        return ($index['primary'] ?? false) === true
            || strtolower($index['name'] ?? '') === 'primary';
    }

    /**
     * Check if a given index definition is a unique index (excluding primary keys).
     *
     * @param  array<string, mixed>  $index  
     * @return bool 
     */
    public function isUnique(array $index): bool
    {
        if ($this->isPrimary($index)) {
            return false;
        }

        return ($index['unique'] ?? false) === true
            || strtolower($index['type'] ?? '') === 'unique';
    }

    /**
     * Check if a given index definition is a regular (non-primary, non-unique) index.
     *
     * @param  array<string, mixed>  $index 
     * @return bool
     */
    public function isIndex(array $index): bool
    {
        return !$this->isPrimary($index) && !$this->isUnique($index);
    }

    /**
     * Get primary key column names from indexes array.
     *
     * @param  array<int, array<string, mixed>>  $indexes  
     * @return array<int, string> 
     */
    public function getPrimaryKeyColumns(array $indexes): array
    {
        foreach ($indexes as $index) {
            if ($this->isPrimary($index) && !empty($index['columns'])) {
                return (array) $index['columns'];
            }
        }

        return [];
    }

    /**
     * Check if a column has a single-column primary key.
     *
     * @param  string  $columnName 
     * @param  array<int, array<string, mixed>>  $indexes 
     * @return bool 
     */
    public function isSinglePrimaryKey(string $columnName, array $indexes): bool
    {
        $primaryColumns = array_filter(
            $indexes,
            fn($index) => $this->isPrimary($index) && !empty($index['columns'])
        )[0]['columns'];

        if (count($primaryColumns) !== 1) {
            return false;
        }

        return strtolower($primaryColumns[0]) === strtolower($columnName);
    }

    /**
     * Check if a column has a single-column unique index.
     *
     * @param  string  $columnName 
     * @param  array<int, array<string, mixed>>  $indexes 
     * @return bool 
     */
    public function isSingleUnique(string $columnName, array $indexes): bool
    {
        foreach ($indexes as $index) {
            if (!$this->isUnique($index)) {
                continue;
            }

            $columns = (array) ($index['columns'] ?? []);
            if (count($columns) === 1 && strtolower($columns[0]) === strtolower($columnName)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if a column has a single-column regular index.
     *
     * @param  string  $columnName  
     * @param  array<int, array<string, mixed>>  $indexes  
     * @return bool 
     */
    public function isSingleIndex(string $columnName, array $indexes): bool
    {
        foreach ($indexes as $index) {
            if (!$this->isIndex($index)) {
                continue;
            }

            $columns = (array) ($index['columns'] ?? []);
            if (count($columns) === 1 && strtolower($columns[0]) === strtolower($columnName)) {
                return true;
            }
        }

        return false;
    }
}
