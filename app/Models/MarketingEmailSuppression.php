<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Remembers one lower-case address that asked not to receive marketing email.
 */
#[Fillable([
    'email',
    'unsubscribed_at',
])]
final class MarketingEmailSuppression extends Model
{
    /**
     * Casts the unsubscribe time to an immutable date.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unsubscribed_at' => 'immutable_datetime',
        ];
    }
}
