<?php

namespace SchemaOps\Dropper\Supports;

use SchemaOps\Dropper\Enum\ColumnTypes;

class ColumnTypeValidator
{
    /**
     * Regular expression to match string/char length,
     * e.g., varchar(255), char(36).
     */
    public const REGEX_STRING_LENGTH = '/(?:varchar|char)\((\d+)\)/i';

    /**
     * Regular expression to match decimal precision and scale,
     * e.g., decimal(10, 2) or decimal(10).
     */
    public const REGEX_DECIMAL = '/decimal\((\d+)(?:,\s*(\d+))?\)/i';

    /**
     * Regular expression to match float or double precision and scale,
     * e.g., float(8, 2), double(10, 2).
     */
    public const REGEX_FLOAT_DOUBLE = '/(?:float|double)\((\d+),\s*(\d+)\)/i';

    /**
     * Regular expression to match enum or set definition,
     * e.g., enum('active', 'inactive').
     */
    public const REGEX_ENUM_SET = '/^(?:enum|set)\((.*)\)$/is';

    /**
     * Regular expression to extract quoted values inside enum/set definition.
     */
    public const REGEX_QUOTED_VALUES = "/'((?:''|\\\\.|[^'])*)'/";

    /**
     * Regular expression to match 'on update current_timestamp' in column EXTRA attribute.
     */
    public const REGEX_ON_UPDATE_CURRENT_TIMESTAMP = '/on\s+update\s+current_timestamp(?:\(\))?/i';

    /**
     * Default MySQL collation.
     */
    public const DEFAULT_COLLATION = 'utf8mb4_unicode_ci';

    /**
     * Check if the column type is a string or char type.
     *
     * @param  ColumnTypes|null  $type  Column type enum to inspect.
     * @return bool True if type is string or char, false otherwise.
     */
    public static function isStringOrChar(?ColumnTypes $type): bool
    {
        return in_array($type, [ColumnTypes::STRING, ColumnTypes::CHAR], true);
    }

    /**
     * Check if the column type is a decimal type.
     *
     * @param  ColumnTypes|null  $type  Column type enum to inspect.
     * @return bool True if type is decimal, false otherwise.
     */
    public static function isDecimal(?ColumnTypes $type): bool
    {
        return $type === ColumnTypes::DECIMAL;
    }

    /**
     * Check if the column type is float or double.
     *
     * @param  ColumnTypes|null  $type  Column type enum to inspect.
     * @return bool True if type is float or double, false otherwise.
     */
    public static function isFloatOrDouble(?ColumnTypes $type): bool
    {
        return in_array($type, [ColumnTypes::FLOAT, ColumnTypes::DOUBLE], true);
    }

    /**
     * Check if the column type is enum or set.
     *
     * @param  ColumnTypes|null  $type  Column type enum to inspect.
     * @return bool True if type is enum or set, false otherwise.
     */
    public static function isEnumOrSet(?ColumnTypes $type): bool
    {
        return in_array($type, [ColumnTypes::ENUM , ColumnTypes::SET], true);
    }

    /**
     * Check if the column type is an auto-incrementing primary key type.
     *
     * @param  ColumnTypes|null  $type  Column type enum to inspect.
     * @return bool True if type is an auto-incrementing primary key type, false otherwise.
     */
    public static function isIncrement(?ColumnTypes $type): bool
    {
        return in_array($type, [
            ColumnTypes::BIG_INCREMENTS,
            ColumnTypes::INCREMENTS,
            ColumnTypes::INTEGER_INCREMENTS,
            ColumnTypes::MEDIUM_INCREMENTS,
            ColumnTypes::SMALL_INCREMENTS,
            ColumnTypes::TINY_INCREMENTS,
        ], true);
    }

    /**
     * Check if the column type is an unsigned integer type.
     *
     * @param  ColumnTypes|null  $type  Column type enum to inspect.
     * @return bool True if type is an unsigned integer, false otherwise.
     */
    public static function isUnsignedInteger(?ColumnTypes $type): bool
    {
        return in_array($type, [
            ColumnTypes::UNSIGNED_BIG_INTEGER,
            ColumnTypes::UNSIGNED_INTEGER,
            ColumnTypes::UNSIGNED_MEDIUM_INTEGER,
            ColumnTypes::UNSIGNED_SMALL_INTEGER,
            ColumnTypes::UNSIGNED_TINY_INTEGER,
        ], true);
    }

    /**
     * Convert an unsigned integer column type to its respective auto-incrementing primary key type.
     *
     * @param  ColumnTypes  $type  Unsigned integer column type to convert.
     * @return ColumnTypes|null Corresponding increment column type, or null if not convertible.
     */
    public static function toIncrementType(ColumnTypes $type): ?ColumnTypes
    {
        return match ($type) {
            ColumnTypes::UNSIGNED_BIG_INTEGER => ColumnTypes::BIG_INCREMENTS,
            ColumnTypes::UNSIGNED_INTEGER => ColumnTypes::INTEGER_INCREMENTS,
            ColumnTypes::UNSIGNED_MEDIUM_INTEGER => ColumnTypes::MEDIUM_INCREMENTS,
            ColumnTypes::UNSIGNED_SMALL_INTEGER => ColumnTypes::SMALL_INCREMENTS,
            ColumnTypes::UNSIGNED_TINY_INTEGER => ColumnTypes::TINY_INCREMENTS,
            default => null,
        };
    }

    /**
     * Check if EXTRA attribute contains 'on update current_timestamp'.
     *
     * @param  string|null  $extra  Raw EXTRA attribute value from information_schema.COLUMNS.
     * @return bool True if attribute specifies on update current_timestamp, false otherwise.
     */
    public static function hasOnUpdateCurrentTimestamp(?string $extra): bool
    {
        if (empty($extra)) {
            return false;
        }

        return (bool) preg_match(self::REGEX_ON_UPDATE_CURRENT_TIMESTAMP, $extra);
    }

    /**
     * Check if a table or column has an explicit collation that differs from the default collation.
     *
     * @param  string|null  $collation  Collation name to inspect.
     * @param  string  $defaultCollation  Default collation to compare against.
     * @return bool True if collation is non-empty and differs from default, false otherwise.
     */
    public static function hasExplicitCollation(
        ?string $collation,
        string $defaultCollation = self::DEFAULT_COLLATION
    ): bool {
        if (empty($collation)) {
            return false;
        }

        return strtolower(trim($collation)) !== strtolower(trim($defaultCollation));
    }
}
