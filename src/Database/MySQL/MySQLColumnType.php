<?php

namespace SchemaOps\Dropper\Database\MySQL;

use SchemaOps\Dropper\Enum\ColumnTypes;

class MySQLColumnType
{
    protected static array $map = [
        'tinyint' => ColumnTypes::TINY_INTEGER,
        'smallint' => ColumnTypes::SMALL_INTEGER,
        'mediumint' => ColumnTypes::MEDIUM_INTEGER,
        'int' => ColumnTypes::INTEGER,
        'integer' => ColumnTypes::INTEGER,
        'bigint' => ColumnTypes::BIG_INTEGER,
        'unsigned_big' => ColumnTypes::UNSIGNED_BIG_INTEGER,
        'bit' => ColumnTypes::BIT,
        'decimal' => ColumnTypes::DECIMAL,
        'numeric' => ColumnTypes::DECIMAL,
        'dec' => ColumnTypes::DECIMAL,
        'fixed' => ColumnTypes::DECIMAL,
        'float' => ColumnTypes::FLOAT,
        'double' => ColumnTypes::DOUBLE,
        'real' => ColumnTypes::DOUBLE,
        'double precision' => ColumnTypes::DOUBLE,
        'char' => ColumnTypes::CHAR,
        'varchar' => ColumnTypes::STRING,
        'binary' => ColumnTypes::BINARY,
        'varbinary' => ColumnTypes::VARBINARY,
        'tinyblob' => ColumnTypes::TINY_BLOB,
        'blob' => ColumnTypes::BLOB,
        'mediumblob' => ColumnTypes::MEDIUM_BLOB,
        'longblob' => ColumnTypes::LONG_BLOB,
        'tinytext' => ColumnTypes::TINY_TEXT,
        'text' => ColumnTypes::TEXT,
        'mediumtext' => ColumnTypes::MEDIUM_TEXT,
        'longtext' => ColumnTypes::LONG_TEXT,
        'enum' => ColumnTypes::ENUM ,
        'set' => ColumnTypes::SET,
        'date' => ColumnTypes::DATE,
        'time' => ColumnTypes::TIME,
        'datetime' => ColumnTypes::DATETIME,
        'timestamp' => ColumnTypes::TIMESTAMP,
        'year' => ColumnTypes::YEAR,
        'json' => ColumnTypes::JSON,
        'geometry' => ColumnTypes::GEOMETRY,
        'point' => ColumnTypes::GEOMETRY,
        'linestring' => ColumnTypes::GEOMETRY,
        'polygon' => ColumnTypes::GEOMETRY,
        'multipoint' => ColumnTypes::GEOMETRY,
        'multilinestring' => ColumnTypes::GEOMETRY,
        'multipolygon' => ColumnTypes::GEOMETRY,
        'geometrycollection' => ColumnTypes::GEOMETRY,
        'geomcollection' => ColumnTypes::GEOMETRY,
    ];
}
