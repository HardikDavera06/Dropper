<?php

namespace SchemaOps\Dropper\Database\MySQL;

use SchemaOps\Dropper\Enum\ColumnTypes;

class MySQLColumnType
{
    public static array $map = [
        'tinyint' => ColumnTypes::TINY_INTEGER,
        'smallint' => ColumnTypes::SMALL_INTEGER,
        'mediumint' => ColumnTypes::MEDIUM_INTEGER,
        'int' => ColumnTypes::INTEGER,
        'integer' => ColumnTypes::INTEGER,
        'bigint' => ColumnTypes::BIG_INTEGER,
        'unsigned_big' => ColumnTypes::UNSIGNED_BIG_INTEGER,
        'unsigned_int' => ColumnTypes::UNSIGNED_INTEGER,
        'unsigned_smallint' => ColumnTypes::UNSIGNED_SMALL_INTEGER,
        'unsigned_tinyint' => ColumnTypes::UNSIGNED_TINY_INTEGER,
        'unsigned_mediumint' => ColumnTypes::UNSIGNED_MEDIUM_INTEGER,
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
        'enum' => ColumnTypes::ENUM,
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

    /**
     * Map database type_name and type to ColumnTypes enum.
     */
    public static function toColumnType(string $typeName, ?string $type = null): ?ColumnTypes
    {
        $key = self::resolveMapKey($typeName, $type);

        return self::$map[$key] ?? null;
    }

    /**
     * Resolve the map key for MySQL column type mapping.
     */
    public static function resolveMapKey(string $typeName, ?string $type = null): string
    {
        $typeName = strtolower(trim($typeName));
        $type = $type ? strtolower(trim($type)) : '';

        $isUnsigned = str_contains($type, 'unsigned');

        if ($isUnsigned) {
            $unsignedKey = match ($typeName) {
                'bigint' => 'unsigned_big',
                'int', 'integer' => 'unsigned_int',
                'smallint' => 'unsigned_smallint',
                'tinyint' => 'unsigned_tinyint',
                'mediumint' => 'unsigned_mediumint',
                default => null,
            };

            if ($unsignedKey && isset(self::$map[$unsignedKey])) {
                return $unsignedKey;
            }
        }

        return $typeName;
    }

    /**
     * Get the mapped ColumnTypes by exact key.
     */
    public static function get(string $key): ?ColumnTypes
    {
        return self::$map[strtolower(trim($key))] ?? null;
    }

    /**
     * Check if map has key.
     */
    public static function has(string $key): bool
    {
        return isset(self::$map[strtolower(trim($key))]);
    }

    /**
     * Get the full mapping array.
     *
     * @return array<string, ColumnTypes>
     */
    public static function getMap(): array
    {
        return self::$map;
    }
}
