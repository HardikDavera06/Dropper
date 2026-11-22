<?php

namespace SchemaOps\Dropper\Enum;

enum ColumnTypes: string
{
    // Integer types
    case BIG_INTEGER = 'bigInteger';
    case INTEGER = 'integer';
    case MEDIUM_INTEGER = 'mediumInteger';
    case SMALL_INTEGER = 'smallInteger';
    case TINY_INTEGER = 'tinyInteger';

    // Unsigned integer types
    case UNSIGNED_BIG_INTEGER = 'unsignedBigInteger';
    case UNSIGNED_INTEGER = 'unsignedInteger';
    case UNSIGNED_MEDIUM_INTEGER = 'unsignedMediumInteger';
    case UNSIGNED_SMALL_INTEGER = 'unsignedSmallInteger';
    case UNSIGNED_TINY_INTEGER = 'unsignedTinyInteger';

    // Auto-incrementing primary-key methods
    case BIG_INCREMENTS = 'bigIncrements';
    case INCREMENTS = 'increments';
    case INTEGER_INCREMENTS = 'integerIncrements';
    case MEDIUM_INCREMENTS = 'mediumIncrements';
    case SMALL_INCREMENTS = 'smallIncrements';
    case TINY_INCREMENTS = 'tinyIncrements';

    // Bit and Boolean
    case BIT = 'bit';
    case BOOLEAN = 'boolean';

    // Character types
    case CHAR = 'char';
    case STRING = 'string';
    case TEXT = 'text';
    case TINY_TEXT = 'tinyText';
    case MEDIUM_TEXT = 'mediumText';
    case LONG_TEXT = 'longText';

    // Binary types
    case BINARY = 'binary';
    case VARBINARY = 'varbinary';
    case TINY_BLOB = 'tinyBlob';
    case BLOB = 'blob';
    case MEDIUM_BLOB = 'mediumBlob';
    case LONG_BLOB = 'longBlob';

    // Numeric types
    case DECIMAL = 'decimal';
    case FLOAT = 'float';
    case DOUBLE = 'double';

    // Special string types
    case ENUM = 'enum';
    case SET = 'set';

    // Date and time
    case DATE = 'date';
    case DATETIME = 'dateTime';
    case DATETIME_TZ = 'dateTimeTz';
    case TIME = 'time';
    case TIME_TZ = 'timeTz';
    case TIMESTAMP = 'timestamp';
    case TIMESTAMP_TZ = 'timestampTz';
    case YEAR = 'year';

    // JSON
    case JSON = 'json';
    // PostgreSQL: native JSONB
    case JSONB = 'jsonb';

    // Spatial types
    case GEOMETRY = 'geometry';
    // PostgreSQL/PostGIS and SQL Server: geography
    case GEOGRAPHY = 'geography';

    // Address and identifier helpers
    case IP_ADDRESS = 'ipAddress';
    case MAC_ADDRESS = 'macAddress';
    case UUID = 'uuid';

    // Laravel convenience methods
    case REMEMBER_TOKEN = 'rememberToken';
    case SOFT_DELETES = 'softDeletes';
    case SOFT_DELETES_TZ = 'softDeletesTz';
    case TIMESTAMPS = 'timestamps';
    case TIMESTAMPS_TZ = 'timestampsTz';
}
