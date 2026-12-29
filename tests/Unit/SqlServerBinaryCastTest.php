<?php

namespace Tests\Unit;

use App\Database\Casts\SqlServerBinary;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\TestCase;

/**
 * Verifies that the binary cast returns the same bytes on every read of a driver stream.
 */
final class SqlServerBinaryCastTest extends TestCase
{
    /**
     * Confirms a second read of a PostgreSQL-style bytea stream returns the item instead of an empty string.
     */
    public function test_repeated_reads_of_one_stream_return_the_same_bytes(): void
    {
        $item = "\xF6\x05\x69\x00\xFF\x80\x01\x02\x03\x04";
        $stream = fopen('php://memory', 'r+b');
        fwrite($stream, $item);
        rewind($stream);
        $cast = new SqlServerBinary;
        $model = new class extends Model {};

        $this->assertSame($item, $cast->get($model, 'item_binary', $stream, []));
        $this->assertSame($item, $cast->get($model, 'item_binary', $stream, []));

        fclose($stream);
    }
}
