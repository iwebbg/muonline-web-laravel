<?php

namespace App\Marketing;

/**
 * Carries one game account that may receive marketing email.
 */
final readonly class MarketingAudienceMember
{
    /**
     * Creates the member from the account identifier and its registered address.
     */
    public function __construct(
        public string $accountId,
        public string $email,
    ) {}
}
