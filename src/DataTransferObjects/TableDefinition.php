<?php

namespace SchemaOps\Dropper\DataTransferObjects;


class TableDefinition
{
    /**
     * Define table schema structure details 
     * @param string $table
     * @param array $columns
     * @param array $indexes
     * @param array $foreignKeys
     * @param array $options
     */
    public function __construct(
        public string $table,
        public array $columns,
        public array $indexes,
        public array $foreignKeys,
        public array $options
    ) {
    }
}