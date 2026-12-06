<?php

namespace SchemaOps\Dropper\Generators;

class Index
{
    /**
     * Generate composite / fulltext / spatial index definitions for migration.
     * Single-column indexes are emitted inline on the column definition,
     * so this method only emits:
     *   - Any fulltext / spatial index (single or composite)
     *   - Composite btree indexes (unique, regular, primary)
     *
     * @param  array<int, array<string, mixed>>  $indexes
     * @param  array<int, array<string, mixed>>  $foreignKeys  Used to skip pure FK-backing indexes.
     * @return array<int, string>
     */
    public function generate(array $indexes, array $foreignKeys = []): array
    {
        $definitions = [];

        // Build a set of FK-backing index names so we can skip them.
        $fkIndexNames = $this->buildForeignKeyIndexNames($foreignKeys);

        foreach ($indexes as $index) {
            $columns = (array) ($index['columns'] ?? []);

            // Single-column indexes are emitted inline on the column
            if (count($columns) <= 1) {
                continue;
            }

            $name  = $index['name'] ?? '';
            $type  = strtolower($index['type'] ?? '');

            // ── Fulltext ────────────────────────────────────────────────────
            if ($type === 'fulltext') {
                $formattedColumns = $this->formatColumns($columns);
                $namePart = !empty($name) ? ", '{$name}'" : '';
                $definitions[] = "\$table->fullText({$formattedColumns}{$namePart});";
                continue;
            }

            // ── Spatial ─────────────────────────────────────────────────────
            if ($type === 'spatial') {
                $formattedColumns = $this->formatColumns($columns);
                $namePart = !empty($name) ? ", '{$name}'" : '';
                $definitions[] = "\$table->spatialIndex({$formattedColumns}{$namePart});";
                continue;
            }

            // Skip pure FK-backing indexes (MySQL auto-creates them)
            if (!empty($name) && isset($fkIndexNames[$name])) {
                continue;
            }

            $formattedColumns = $this->formatColumns($columns);

            if ($this->isUnique($index)) {
                $namePart = !empty($name) ? ", '{$name}'" : '';
                $definitions[] = "\$table->unique({$formattedColumns}{$namePart});";
            } elseif ($this->isPrimary($index)) {
                // For composite primary keys, never pass the name 'primary' – Laravel
                // generates it automatically.
                $definitions[] = "\$table->primary({$formattedColumns});";
            } else {
                // Regular composite btree index
                $namePart = !empty($name) ? ", '{$name}'" : '';
                $definitions[] = "\$table->index({$formattedColumns}{$namePart});";
            }
        }

        return $definitions;
    }

    /**
     * Format an array of column names as a Blueprint argument.
     * Single column  → 'col'
     * Multiple       → ['col1', 'col2']
     */
    protected function formatColumns(array $columns): string
    {
        if (count($columns) === 1) {
            return "'" . $columns[0] . "'";
        }

        return "['" . implode("', '", $columns) . "']";
    }

    /**
     * Build a lookup of index names that exist solely to back a foreign key.
     * MySQL silently creates an index with the same name as the FK constraint.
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
     * Check if a given index definition is a primary key.
     *
     * @param  array<string, mixed>  $index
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
     * Check if a given index definition is a regular (non-primary, non-unique, non-fulltext, non-spatial) index.
     *
     * @param  array<string, mixed>  $index
     */
    public function isIndex(array $index): bool
    {
        $type = strtolower($index['type'] ?? '');
        return !$this->isPrimary($index)
            && !$this->isUnique($index)
            && $type !== 'fulltext'
            && $type !== 'spatial';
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
     * @param  array<int, array<string, mixed>>  $indexes
     */
    public function isSinglePrimaryKey(string $columnName, array $indexes): bool
    {
        $primaryColumns = $this->getPrimaryKeyColumns($indexes);

        if (count($primaryColumns) !== 1) {
            return false;
        }

        return strtolower($primaryColumns[0]) === strtolower($columnName);
    }

    /**
     * Check if a column has a single-column unique index.
     *
     * @param  array<int, array<string, mixed>>  $indexes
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
     * Check if a column has a single-column regular (btree) index.
     * Excludes fulltext and spatial index types.
     *
     * @param  array<int, array<string, mixed>>  $indexes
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

    /**
     * Check if a column has a single-column fulltext index.
     *
     * @param  array<int, array<string, mixed>>  $indexes
     */
    public function isSingleFulltext(string $columnName, array $indexes): bool
    {
        foreach ($indexes as $index) {
            if (strtolower($index['type'] ?? '') !== 'fulltext') {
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
     * Check if a column has a single-column spatial index.
     *
     * @param  array<int, array<string, mixed>>  $indexes
     */
    public function isSingleSpatial(string $columnName, array $indexes): bool
    {
        foreach ($indexes as $index) {
            if (strtolower($index['type'] ?? '') !== 'spatial') {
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
