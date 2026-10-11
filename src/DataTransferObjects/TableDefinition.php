<?php

namespace SchemaOps\Dropper\DataTransferObjects;


class TableDefinition 
{
    public function __construct(
        protected string $name,
        protected array $columns,
        protected array $indexes,
        protected array $foreignKeys,
        protected array $options
    ) {}
}