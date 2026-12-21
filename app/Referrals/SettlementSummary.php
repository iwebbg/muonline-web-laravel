<?php

namespace App\Referrals;

/**
 * Counts what one settlement run did, for the console output.
 */
final readonly class SettlementSummary
{
    /**
     * Creates the immutable totals of one run.
     */
    public function __construct(
        public int $checked,
        public int $paid,
        public int $rejected,
        public int $failed,
    ) {}
}
