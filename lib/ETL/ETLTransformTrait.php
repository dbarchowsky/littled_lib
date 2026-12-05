<?php

namespace Littled\ETL;

trait ETLTransformTrait
{
    /**
     * Transform SQL to cast a FLOAT column in a SELECT statement to DECIMAL(10,2).
     * @param string $query
     * @param array|string $columnList
     * @return string
     */
    protected static function transformBinaryColumnToBoolean(string $query, array|string $columnList): string
    {
        return static::transformColumnExpression(
            $query,
            $columnList,
            'CAST(`%s` AS UNSIGNED) <> 0 AS `%s`'
        );
    }

    /**
     * Replaces column references in a query with a formatted SQL expression.
     * @param string $query
     * @param array|string $columnList
     * @param string $replacementFormat
     * @return string
     */
    private static function transformColumnExpression(
        string $query,
        array|string $columnList,
        string $replacementFormat
    ): string {
        foreach ((array)$columnList as $column) {
            $quotedColumn = preg_quote($column, '/');

            $query = preg_replace(
                "/(?<![A-Za-z0-9_`])`?$quotedColumn`?(?![A-Za-z0-9_`])/",
                sprintf($replacementFormat, $column, $column),
                $query
            );
        }

        return $query;
    }

    /**
     * Transform SQL to cast a FLOAT column in a SELECT statement to DECIMAL(10,2).
     * @param string $query
     * @param array|string $columnList
     * @return string
     */
    protected static function transformFloatColumnToDecimal(string $query, array|string $columnList): string
    {
        return static::transformColumnExpression(
            $query,
            $columnList,
            'CAST(`%s` AS DECIMAL(10,2)) AS `%s`'
        );
    }
}