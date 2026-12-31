<?php

namespace App\Database;

use Illuminate\Contracts\Database\Query\Builder;

/**
 * Gives name searches and rankings over the game tables one meaning on SQL Server and PostgreSQL.
 *
 * SQL Server compares text without case and sorts empty values last in a descending order; PostgreSQL does neither.
 * Every other driver keeps the query the repositories always used.
 */
final class GameTextQuery
{
    /**
     * Limits the query to rows whose column contains the text, ignoring case.
     */
    public static function whereContains(Builder $query, string $column, string $text): void
    {
        if (self::isPostgres($query)) {
            CaseInsensitiveContains::apply($query, $column, $text);

            return;
        }

        $query->where($column, 'like', '%'.$text.'%');
    }

    /**
     * Limits the query to one name in any letter case.
     */
    public static function whereNameEquals(Builder $query, string $column, string $name): void
    {
        if (! self::isPostgres($query)) {
            $query->where($column, $name);

            return;
        }

        $wrappedColumn = $query->getGrammar()->wrap($column);

        $query->whereRaw('lower('.$wrappedColumn.') = lower(?)', [$name]);
    }

    /**
     * Orders by a number from high to low, counting an empty value as zero.
     */
    public static function orderByDescending(Builder $query, string $column): void
    {
        if (! self::isPostgres($query)) {
            $query->orderByDesc($column);

            return;
        }

        $wrappedColumn = $query->getGrammar()->wrap($column);

        $query->orderByRaw('COALESCE('.$wrappedColumn.', 0) DESC');
    }

    /**
     * Returns the bytes of a binary column, which PostgreSQL hands out as a stream; null stays null.
     */
    public static function bytes(mixed $value): ?string
    {
        if (is_resource($value)) {
            $contents = stream_get_contents($value);

            return $contents === false ? null : $contents;
        }

        return is_string($value) ? $value : null;
    }

    /**
     * Reports whether the query runs on PostgreSQL.
     */
    private static function isPostgres(Builder $query): bool
    {
        return $query->getConnection()->getDriverName() === 'pgsql';
    }
}
