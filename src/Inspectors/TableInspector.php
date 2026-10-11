<?php

namespace SchemaOps\Dropper\Inspectors;

use SchemaOps\Dropper\DataTransferObjects\TableDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TableInspector
{

    public function inspect(string $table) : TableDefinition
    {
        return  new TableDefinition(
            name: $table,
            columns: $this->getColumns($table),
            indexes: $this->getIndexes($table),
            foreignKeys: $this->getForeignKeys($table),
            options: $this->getTableOptions($table)
        );
    }
    
    private function getColumns(string $table): array
    {
        return Schema::getColumns($table);
    }

    private function getIndexes(string $table): array
    {
        return Schema::getIndexes($table);
    }

    private function getForeignKeys(string $table): array
    {
        return Schema::getForeignKeys($table);
    }

    private function getTableOptions(string $table): array
    {
        $tableDetails = DB::selectOne("
            SELECT
                t.ENGINE,
                t.TABLE_COLLATION,
                t.TABLE_COMMENT,
                c.CHARACTER_SET_NAME
            FROM information_schema.TABLES t
            JOIN information_schema.COLLATIONS c
                ON c.COLLATION_NAME = t.TABLE_COLLATION
            WHERE t.TABLE_SCHEMA = DATABASE()
            AND t.TABLE_NAME = ?
        ", [$table]);

        return [
            'engine' => $tableDetails->ENGINE,
            'charset' => $tableDetails->CHARACTER_SET_NAME,
            'collation' => $tableDetails->TABLE_COLLATION,
            'comment' => $tableDetails->TABLE_COMMENT,
        ];
    }
}