<?php

namespace SchemaOps\Dropper\DataTransferObjects;


class TableDefinition
{
    public function __construct(
        public string $table,
        public array $columns,
        public array $indexes,
        public array $foreignKeys,
        public array $options
    ) {
    }
}