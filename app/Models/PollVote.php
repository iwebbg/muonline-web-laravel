<?php

namespace App\Models;

use Database\Factories\PollVoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Stores one game account's final vote; it keeps only the account id and the time.
 */
#[Fillable([
    'poll_id',
    'poll_option_id',
    'account_id',
])]
final class PollVote extends Model
{
    /** @use HasFactory<PollVoteFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * Casts the option reference to an integer.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'poll_id' => 'integer',
            'poll_option_id' => 'integer',
        ];
    }
}
