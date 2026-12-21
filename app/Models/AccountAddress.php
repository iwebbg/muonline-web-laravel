<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Records one hashed network from which an account registered or signed in.
 */
#[Fillable(['account_id', 'ip_hash', 'last_seen_at'])]
final class AccountAddress extends Model
{
    /**
     * Casts the last visit to an immutable date.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_seen_at' => 'immutable_datetime',
        ];
    }
}
