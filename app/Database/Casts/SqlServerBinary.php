<?php

namespace App\Database\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Expression;
use InvalidArgumentException;
use RuntimeException;

/**
 * Persists arbitrary binary bytes without passing them through SQL Server's
 * Unicode string parameter conversion or PostgreSQL's UTF-8 text parameters.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
final class SqlServerBinary implements CastsAttributes
{
    /**
     * Returns the exact bytes supplied by the database driver, also when read more than once.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_resource($value)) {
            // Eloquent keeps the driver's stream and calls this cast on every read of the
            // attribute. Without the rewind a second read starts at the end of the stream and
            // returns an empty string, which reached the warehouse as an empty item.
            if (stream_get_meta_data($value)['seekable']) {
                rewind($value);
            }

            $bytes = stream_get_contents($value);

            if ($bytes === false) {
                throw new RuntimeException("Unable to read the {$key} binary stream.");
            }

            return $bytes;
        }

        if ($value instanceof Expression) {
            $literal = $value->getValue($model->getConnection()->getQueryGrammar());

            if (is_string($literal) && str_starts_with($literal, '0x')) {
                $bytes = hex2bin(substr($literal, 2));

                if ($bytes !== false) {
                    return $bytes;
                }
            }

            if (is_string($literal) && preg_match("/\\Adecode\\('([0-9a-f]*)', 'hex'\\)\\z/", $literal, $hexDigits) === 1) {
                $bytes = hex2bin($hexDigits[1]);

                if ($bytes !== false) {
                    return $bytes;
                }
            }
        }

        if (! is_string($value)) {
            throw new InvalidArgumentException("The {$key} attribute must contain binary string data.");
        }

        return $value;
    }

    /**
     * Writes item bytes as a binary literal, so no driver reads them as text.
     *
     * SQL Server receives a varbinary literal instead of an nvarchar parameter. PostgreSQL receives
     * decode('...', 'hex'), because a plain string parameter is sent as UTF-8 text and bytes that are
     * not valid UTF-8 are refused before they reach the bytea column. bin2hex() yields only 0-9 and a-f.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            throw new InvalidArgumentException("The {$key} attribute must contain binary string data.");
        }

        $driverName = $model->getConnection()->getDriverName();

        if ($driverName === 'pgsql') {
            return new Expression("decode('".bin2hex($value)."', 'hex')");
        }

        if ($driverName !== 'sqlsrv') {
            return $value;
        }

        return new Expression('0x'.strtoupper(bin2hex($value)));
    }
}
