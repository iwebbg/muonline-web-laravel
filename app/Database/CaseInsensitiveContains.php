<?php

namespace App\Database;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

/**
 * Adds a "column contains this text, ignoring case" condition that behaves the same on SQLite,
 * PostgreSQL and SQL Server, with the user's text matched literally.
 *
 * PostgreSQL's LIKE is case-sensitive, so it uses ILIKE there. None of the drivers escapes
 * wildcards by default, so the condition always names backslash as the ESCAPE character.
 */
final class CaseInsensitiveContains
{
    private const ESCAPE_CHARACTER = '\\';

    /**
     * Limits the query to rows whose column contains the term, ignoring case.
     *
     * @param  string  $column  A column name, also a JSON path such as "item_snapshot->name".
     */
    public static function apply(Builder $query, string $column, string $term): void
    {
        $baseQuery = $query instanceof EloquentBuilder
            ? $query->getQuery()
            : $query;
        $driver = $baseQuery->getConnection()->getDriverName();
        $wrappedColumn = $baseQuery->getGrammar()->wrap($column);
        $operator = $driver === 'pgsql' ? 'ilike' : 'like';
        $pattern = '%'.self::escapeWildcards($term, $driver).'%';

        $query->whereRaw(
            $wrappedColumn.' '.$operator." ? escape '".self::ESCAPE_CHARACTER."'",
            [$pattern],
        );
    }

    /**
     * Escapes the characters LIKE treats as wildcards so the term matches literally.
     *
     * SQL Server also reads "[" as the start of a character class.
     */
    public static function escapeWildcards(string $term, string $driver): string
    {
        $specialCharacters = [self::ESCAPE_CHARACTER, '%', '_'];

        if ($driver === 'sqlsrv') {
            $specialCharacters[] = '[';
        }

        $replacements = [];

        foreach ($specialCharacters as $specialCharacter) {
            $replacements[$specialCharacter] = self::ESCAPE_CHARACTER.$specialCharacter;
        }

        return strtr($term, $replacements);
    }
}
