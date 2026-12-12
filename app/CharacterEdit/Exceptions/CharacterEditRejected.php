<?php

namespace App\CharacterEdit\Exceptions;

use App\CharacterEdit\CharacterEditBlockReason;
use RuntimeException;

/**
 * Reports a safe, stable reason for rejecting one administrator character edit.
 */
final class CharacterEditRejected extends RuntimeException
{
    /**
     * Creates a rejection with the HTTP status exposed by the administrator endpoint.
     */
    public function __construct(
        public readonly CharacterEditBlockReason $reason,
        public readonly int $httpStatus = 422,
    ) {
        parent::__construct($reason->value);
    }
}
