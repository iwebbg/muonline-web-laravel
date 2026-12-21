<?php

namespace App\Models;

use Database\Factories\AccountSignupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Remembers when and from which hashed network an account registered and confirmed its email.
 */
#[Fillable(['account_id', 'ip_hash', 'email_domain', 'email_hash', 'registered_at', 'verified_at'])]
final class AccountSignup extends Model
{
    /** @use HasFactory<AccountSignupFactory> */
    use HasFactory;

    /**
     * Casts the registration timestamps to immutable dates.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registered_at' => 'immutable_datetime',
            'verified_at' => 'immutable_datetime',
        ];
    }
}
