<?php

namespace App\Models;

use App\Game\Operations\CharacterOperationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Records an administrator's idempotent character field edit with before/after snapshots.
 */
#[Fillable([
    'idempotency_key',
    'administrator_id',
    'character_name',
    'account_id',
    'status',
    'reason',
    'context_snapshot',
    'before_snapshot',
    'after_snapshot',
    'failure_code',
    'completed_at',
])]
final class CharacterEditOperation extends Model
{
    /**
     * Casts the status enum and immutable audit snapshots.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'administrator_id' => 'integer',
            'status' => CharacterOperationStatus::class,
            'context_snapshot' => 'array',
            'before_snapshot' => 'array',
            'after_snapshot' => 'array',
            'completed_at' => 'immutable_datetime',
        ];
    }
}
