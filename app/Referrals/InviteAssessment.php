<?php

namespace App\Referrals;

/**
 * Carries the outcome of one eligibility check: pay, wait for something or refuse for a reason.
 */
final readonly class InviteAssessment
{
    /**
     * Creates one outcome; both reasons are null only when the reward may be paid.
     */
    private function __construct(
        public ?InviteWaitReason $waitReason,
        public ?InviteRejectionReason $rejectionReason,
    ) {}

    /**
     * Confirms that every account-level condition is met.
     */
    public static function eligible(): self
    {
        return new self(waitReason: null, rejectionReason: null);
    }

    /**
     * Keeps the reward pending until the given condition is met.
     */
    public static function waitingFor(InviteWaitReason $reason): self
    {
        return new self(waitReason: $reason, rejectionReason: null);
    }

    /**
     * Refuses the reward permanently for the given reason.
     */
    public static function rejected(InviteRejectionReason $reason): self
    {
        return new self(waitReason: null, rejectionReason: $reason);
    }
}
