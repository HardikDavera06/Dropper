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
    public const REGEX_QUOTED_VALUES = "/'((?:\\\\.|[^'])*)'/";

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
     * @param ColumnTypes $type
     * @return bool
     */
    public static function isStringOrChar(?ColumnTypes $type): bool
    {
        return in_array($type, [ColumnTypes::STRING, ColumnTypes::CHAR], true);
    }

    /**
     * Check if the column type is a decimal type.
     * @param ColumnTypes $type
     * @return bool
     */
    public static function isDecimal(?ColumnTypes $type): bool
    {
        return $type === ColumnTypes::DECIMAL;
    }

    /**
     * Check if the column type is float or double.
     * @param ColumnTypes $type
     * @return bool
     */
    public static function isFloatOrDouble(?ColumnTypes $type): bool
    {
        return in_array($type, [ColumnTypes::FLOAT, ColumnTypes::DOUBLE], true);
    }

    /**
     * Check if the column type is enum or set.
     * @param ColumnTypes $type
     * @return bool
     */
    public static function isEnumOrSet(?ColumnTypes $type): bool
    {
        return in_array($type, [ColumnTypes::ENUM , ColumnTypes::SET], true);
    }

    /**
     * Check if EXTRA attribute contains 'on update current_timestamp'.
     * @param string $extra
     * @return bool
     */
    public static function hasOnUpdateCurrentTimestamp(?string $extra): bool
    {
        if (empty($extra)) {
            return false;
        }

        return (bool) preg_match(self::REGEX_ON_UPDATE_CURRENT_TIMESTAMP, $extra);
    }

    /**
     * Check if a column has an explicit collation that differs from the default collation.
     * @param string $collation
     * @param string $defaultCollation 
     * @return bool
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
