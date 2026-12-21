<?php

namespace App\Referrals\Actions;

use App\Models\AccountSignup;
use App\Models\Referral;
use App\Models\WelcomeBonus;
use App\Referrals\AddressFingerprint;
use App\Referrals\EmailIdentity;
use App\Referrals\InviteCodes;
use App\Referrals\InviteRewardStatus;
use App\Referrals\InviteWaitReason;
use App\Referrals\ReferralSettingReader;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Str;

/**
 * Opens the welcome bonus and the permanent invite link of one newly registered account.
 */
final readonly class RecordAccountSignup
{
    /**
     * Creates the action with the live policy, invite codes and transaction boundary.
     */
    public function __construct(
        private DatabaseManager $database,
        private ReferralSettingReader $settingReader,
        private InviteCodes $inviteCodes,
        private RecordAccountAddress $recordAccountAddress,
    ) {}

    /**
     * Records the registration once; a name that was registered before keeps its first record.
     *
     * Only programs switched on at this moment apply, so older accounts never receive a late bonus.
     */
    public function handle(
        string $accountId,
        string $email,
        ?string $ipAddress,
        ?string $inviteCode,
    ): void {
        $settings = $this->settingReader->current();
        $referrerAccountId = $settings->referralEnabled
            ? $this->inviteCodes->accountFor($inviteCode)
            : null;

        $this->database->transaction(function () use (
            $accountId,
            $email,
            $ipAddress,
            $settings,
            $referrerAccountId,
        ): void {
            $ipHash = AddressFingerprint::for($ipAddress);
            $signup = AccountSignup::query()->firstOrCreate(
                ['account_id' => $accountId],
                [
                    'ip_hash' => $ipHash,
                    'email_domain' => EmailIdentity::domain($email),
                    'email_hash' => EmailIdentity::fingerprint($email),
                    'registered_at' => now(),
                ],
            );

            $this->recordAccountAddress->handle($accountId, $ipAddress);

            if (! $signup->wasRecentlyCreated) {
                return;
            }

            if ($settings->welcomeEnabled) {
                WelcomeBonus::query()->create([
                    'public_id' => (string) Str::uuid(),
                    'account_id' => $accountId,
                    'ip_hash' => $ipHash,
                    'status' => InviteRewardStatus::Pending,
                    'waiting_for' => InviteWaitReason::Email,
                ]);
            }

            if ($referrerAccountId !== null) {
                Referral::query()->create([
                    'public_id' => (string) Str::uuid(),
                    'invited_account_id' => $accountId,
                    'referrer_account_id' => $referrerAccountId,
                    'status' => InviteRewardStatus::Pending,
                    'waiting_for' => InviteWaitReason::Email,
                ]);
            }
        });
    }
}
