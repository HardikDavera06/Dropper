<?php

namespace SchemaOps\Dropper\Database\PostgreSQL;

class PostgreSQLColumnType
{
    protected static array $map = [

        'jsonb' => ColumnTypes::JSONB,
        'uuid' => ColumnTypes::UUID,

        'inet' => ColumnTypes::IP_ADDRESS,
        'cidr' => ColumnTypes::STRING,
        'macaddr' => ColumnTypes::MAC_ADDRESS,
        'macaddr8' => ColumnTypes::MAC_ADDRESS,

        'interval' => ColumnTypes::STRING,
        'bytea' => ColumnTypes::BINARY,

        'xml' => ColumnTypes::TEXT,
        'geography' => ColumnTypes::GEOGRAPHY,

    ];
}