<?php

namespace App\Referrals;

use App\Auth\GameAccount;
use App\Auth\GameAccountUserProvider;
use App\Game\Contracts\AccountReadRepository;
use App\Models\AccountAddress;
use App\Models\AccountSignup;
use App\Models\Referral;
use App\Models\WelcomeBonus;

/**
 * Checks accounts, networks and heroes for one reward without writing anything.
 */
final readonly class InviteEligibility
{
    /**
     * Creates the check with the read-only game account and character sources.
     */
    public function __construct(
        private GameAccountUserProvider $gameAccounts,
        private AccountReadRepository $accountCharacters,
        private InviteRequirements $requirements,
    ) {}

    /**
     * Assesses one welcome bonus apart from the per-network limit, which needs a row lock.
     */
    public function assessWelcomeBonus(WelcomeBonus $bonus, ReferralSettings $settings): InviteAssessment
    {
        $signup = $this->signupFor($bonus->account_id);

        if ($signup?->verified_at === null) {
            return InviteAssessment::waitingFor(InviteWaitReason::Email);
        }

        if ($settings->blocksEmailDomain($signup->email_domain)) {
            return InviteAssessment::rejected(InviteRejectionReason::DisposableEmail);
        }

        $characters = $this->accountCharacters->charactersFor($bonus->account_id);

        if (! $this->requirements->earnsWelcomeBonus($settings, $characters)) {
            return InviteAssessment::waitingFor(InviteWaitReason::Progress);
        }

        return $this->assessAccountState($this->gameAccount($bonus->account_id));
    }

    /**
     * Assesses one invite apart from the referrer limits, which need a row lock.
     */
    public function assessReferral(Referral $referral, ReferralSettings $settings): InviteAssessment
    {
        $signup = $this->signupFor($referral->invited_account_id);

        if ($signup?->verified_at === null) {
            return InviteAssessment::waitingFor(InviteWaitReason::Email);
        }

        if ($settings->blocksEmailDomain($signup->email_domain)) {
            return InviteAssessment::rejected(InviteRejectionReason::DisposableEmail);
        }

        $referrerAccount = $this->gameAccount($referral->referrer_account_id);

        if ($this->isSelfInvite($referral, $signup, $referrerAccount)) {
            return InviteAssessment::rejected(InviteRejectionReason::SelfInvite);
        }

        if ($settings->rejectSameAddress && $this->shareAnAddress($referral)) {
            return InviteAssessment::rejected(InviteRejectionReason::SameAddress);
        }

        $characters = $this->accountCharacters->charactersFor($referral->invited_account_id);

        if (! $this->requirements->earnsInviteReward($settings, $characters)) {
            return InviteAssessment::waitingFor(InviteWaitReason::Progress);
        }

        $oldEnoughAt = $signup->registered_at->addDays($settings->minimumAccountAgeDays);

        if ($oldEnoughAt->isFuture()) {
            return InviteAssessment::waitingFor(InviteWaitReason::AccountAge);
        }

        $referrerState = $this->assessAccountState($referrerAccount);

        if ($referrerState->rejectionReason !== null) {
            return $referrerState;
        }

        return $this->assessAccountState($this->gameAccount($referral->invited_account_id));
    }

    /**
     * Refuses rewards for removed accounts and for accounts blocked by moderation.
     */
    private function assessAccountState(?GameAccount $account): InviteAssessment
    {
        if ($account === null) {
            return InviteAssessment::rejected(InviteRejectionReason::MissingAccount);
        }

        if ($account->blocked) {
            return InviteAssessment::rejected(InviteRejectionReason::BlockedAccount);
        }

        return InviteAssessment::eligible();
    }

    /**
     * Recognizes one person behind both accounts by the account name or by the same mailbox.
     */
    private function isSelfInvite(
        Referral $referral,
        AccountSignup $invitedSignup,
        ?GameAccount $referrerAccount,
    ): bool {
        if (strcasecmp($referral->referrer_account_id, $referral->invited_account_id) === 0) {
            return true;
        }

        $referrerEmail = $referrerAccount?->email ?? '';

        if ($referrerEmail === '') {
            return false;
        }

        return hash_equals($invitedSignup->email_hash, EmailIdentity::fingerprint($referrerEmail));
    }

    /**
     * Reports whether both accounts ever registered or signed in from the same network.
     */
    private function shareAnAddress(Referral $referral): bool
    {
        $referrerAddresses = AccountAddress::query()
            ->select('ip_hash')
            ->where('account_id', $referral->referrer_account_id);

        return AccountAddress::query()
            ->where('account_id', $referral->invited_account_id)
            ->whereIn('ip_hash', $referrerAddresses)
            ->exists();
    }

    /**
     * Returns the recorded registration of an account.
     */
    private function signupFor(string $accountId): ?AccountSignup
    {
        return AccountSignup::query()
            ->where('account_id', $accountId)
            ->first();
    }

    /**
     * Reads the current email and block state from the game database.
     */
    private function gameAccount(string $accountId): ?GameAccount
    {
        $account = $this->gameAccounts->retrieveById($accountId);

        return $account instanceof GameAccount ? $account : null;
    }
}
