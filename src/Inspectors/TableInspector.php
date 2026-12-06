<?php

namespace SchemaOps\Dropper\Inspectors;

use SchemaOps\Dropper\DataTransferObjects\TableDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TableInspector
{
    /**
     * Inspect table definations
     */
    public function inspect(string $table): TableDefinition
    {
        return new TableDefinition(
            table: $table,
            columns: $this->getColumns($table),
            indexes: $this->getIndexes($table),
            foreignKeys: $this->getForeignKeys($table),
            options: $this->getTableOptions($table)
        );
    }

    /**
     * Get all columns of table, enriched with MySQL/MariaDB EXTRA and COLLATION_NAME metadata.
     */
    private function getColumns(string $table): array
    {
        $columns = Schema::getColumns($table);

        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) || empty($columns)) {
            return $columns;
        }

        $results = DB::select('
            SELECT COLUMN_NAME, EXTRA, COLLATION_NAME
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = ?
        ', [$table]);

        $metadata = [];
        foreach ($results as $row) {
            $metadata[strtolower($row->COLUMN_NAME ?? '')] = [
                'extra'     => $row->EXTRA ?? '',
                'collation' => $row->COLLATION_NAME ?? null,
            ];
        }

        return array_map(function (array $column) use ($metadata): array {
            $lowerName = strtolower($column['name'] ?? '');

            if (! isset($column['extra']) && isset($metadata[$lowerName]['extra'])) {
                $column['extra'] = $metadata[$lowerName]['extra'];
            }

            if (empty($column['collation']) && ! empty($metadata[$lowerName]['collation'])) {
                $column['collation'] = $metadata[$lowerName]['collation'];
            }

            return $column;
        }, $columns);
    }

    /**
     * Get all indexes of table
     */
    private function getIndexes(string $table): array
    {
        return Schema::getIndexes($table);
    }

    /**
     * Get all foreign key of table
     */
    private function getForeignKeys(string $table): array
    {
        return Schema::getForeignKeys($table);
    }

    /**
     * Get extra table options for add configuration in migration
     *
     * @return array{charset: mixed, collation: mixed, comment: mixed, engine: mixed}
     */
    private function getTableOptions(string $table): array
    {
        $driver = DB::getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return [
                'engine' => null,
                'charset' => null,
                'collation' => null,
                'comment' => null,
            ];
        }

        $tableDetails = DB::selectOne('
            SELECT
                t.ENGINE,
                t.TABLE_COLLATION,
                t.TABLE_COMMENT,
                c.CHARACTER_SET_NAME
            FROM information_schema.TABLES t
            LEFT JOIN information_schema.COLLATIONS c
                ON c.COLLATION_NAME = t.TABLE_COLLATION
            WHERE t.TABLE_SCHEMA = DATABASE()
            AND t.TABLE_NAME = ?
        ', [$table]);

        return [
            'engine' => $tableDetails?->ENGINE,
            'charset' => $tableDetails?->CHARACTER_SET_NAME,
            'collation' => $tableDetails?->TABLE_COLLATION,
            'comment' => $tableDetails?->TABLE_COMMENT,
        ];
    }
}
