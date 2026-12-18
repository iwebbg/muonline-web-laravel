<?php

namespace App\Marketing\Exceptions;

use RuntimeException;

/**
 * Reports a campaign action that its current state does not allow.
 */
final class MarketingCampaignRejected extends RuntimeException
{
    /**
     * Creates the exception with the translation key shown to the administrator.
     */
    public function __construct(
        public readonly string $translationKey,
    ) {
        parent::__construct($translationKey);
    }
}
