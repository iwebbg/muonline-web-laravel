<?php

namespace App\Admin\Audit;

use App\Models\AccountCredentialOperation;
use App\Models\AccountPasswordRecoveryOperation;
use App\Models\AccountRegistrationOperation;
use App\Models\AdministratorIdentityRevision;
use App\Models\CharacterEditOperation;
use App\Models\CharacterGrandResetOperation;
use App\Models\CharacterMoveOperation;
use App\Models\CharacterPkClearOperation;
use App\Models\CharacterResetOperation;
use App\Models\CharacterStatAllocationOperation;
use App\Models\CharacterStatResetOperation;
use App\Models\DownloadRevision;
use App\Models\EconomyRecoveryAction;
use App\Models\EventScheduleEntryRevision;
use App\Models\GameCurrencyExchangeRateRevision;
use App\Models\HallOfFameRevision;
use App\Models\ItemGrantOperation;
use App\Models\MarketAdminAction;
use App\Models\ModerationOperation;
use App\Models\ModuleProfileRevision;
use App\Models\NativeAccountPurchase;
use App\Models\NewsPostRevision;
use App\Models\Referral;
use App\Models\ReferralSettingRevision;
use App\Models\ResetProfileRevision;
use App\Models\VoteClaim;
use App\Models\WalletTransaction;
use App\Models\WebsiteSettingRevision;
use App\Models\WebStorageItem;
use App\Models\WelcomeBonus;
use App\Models\ZenBankOperation;
use App\Referrals\InviteRewardStatus;
use App\WebStorage\WebStorageItemStatus;
use App\ZenBank\ZenBankOperationStatus;
use BackedEnum;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use LogicException;

/**
 * Reads application-owned audit tables through one normalized administrator view.
 */
final class AuditLogReader
{
    /**
     * Maps each operation model to its stable audit type and context columns.
     *
     * @var list<array{model: class-string<Model>, type: string, context: list<string>}>
     */
    private const OPERATION_SOURCES = [
        [
            'model' => NativeAccountPurchase::class,
            'type' => 'native_account_purchase',
            'context' => ['game_profile_key', 'kind', 'credit_cost', 'settings_snapshot', 'mutation_snapshot'],
        ],
        [
            'model' => AccountRegistrationOperation::class,
            'type' => 'account_registration',
            'context' => ['settings_snapshot'],
        ],
        [
            'model' => AccountCredentialOperation::class,
            'type' => 'account_credentials',
            'context' => ['settings_snapshot'],
        ],
        [
            'model' => AccountPasswordRecoveryOperation::class,
            'type' => 'account_password_recovery',
            'context' => ['settings_snapshot'],
        ],
        [
            'model' => CharacterResetOperation::class,
            'type' => 'character_reset',
            'context' => ['settings_snapshot'],
        ],
        [
            'model' => CharacterGrandResetOperation::class,
            'type' => 'grand_reset',
            'context' => ['settings_snapshot'],
        ],
        [
            'model' => CharacterStatAllocationOperation::class,
            'type' => 'stat_allocation',
            'context' => ['allocation_snapshot', 'rule_snapshot'],
        ],
        [
            'model' => CharacterStatResetOperation::class,
            'type' => 'stat_reset',
            'context' => ['rule_snapshot'],
        ],
        [
            'model' => CharacterPkClearOperation::class,
            'type' => 'pk_clear',
            'context' => ['rule_snapshot'],
        ],
        [
            'model' => CharacterMoveOperation::class,
            'type' => 'move_to_town',
            'context' => ['rule_snapshot'],
        ],
        [
            'model' => ModerationOperation::class,
            'type' => 'moderation',
            'context' => ['context_snapshot'],
        ],
        [
            'model' => CharacterEditOperation::class,
            'type' => 'character_edit',
            'context' => ['context_snapshot'],
        ],
    ];

    /**
     * Returns the supported allow-listed audit type filters.
     *
     * @return list<string>
     */
    public function supportedTypes(): array
    {
        $types = [
            'reset_profile',
            'game_master_identity',
            'news_content',
            'download_content',
            'wallet_adjustment',
            'market_recovery',
            'item_custody',
            'zen_bank',
            'economy_recovery',
            'vote_reward',
            'friend_invite',
            'welcome_bonus',
            'invite_settings',
            'module_profile',
            'website_settings',
            'event_schedule',
            'hall_of_fame',
            'item_grant',
            'game_currency_rate',
        ];

        foreach (self::OPERATION_SOURCES as $source) {
            $types[] = $source['type'];
        }

        return $types;
    }

    /**
     * Returns one page of normalized audit events inside a bounded date range.
     *
     * @return LengthAwarePaginator<int, array{type: string, subject: string, characterName: string|null, status: string, failureCode: string|null, contextSnapshot: array<string, mixed>, beforeSnapshot: array<string, mixed>|null, afterSnapshot: array<string, mixed>|null, occurredAt: string, occurredAtDisplay: string}>
     */
    public function paginate(
        ?string $type,
        ?string $status,
        ?string $search,
        DateTimeInterface $dateFrom,
        DateTimeInterface $dateTo,
        int $perPage = 20,
        ?int $page = null,
    ): LengthAwarePaginator {
        $currentPage = $page ?? LengthAwarePaginator::resolveCurrentPage();
        $entries = $this->latest(
            limit: null,
            type: $type,
            status: $status,
            search: $search,
            dateFrom: $dateFrom,
            dateTo: $dateTo,
        );
        $pageEntries = array_slice(
            $entries,
            ($currentPage - 1) * $perPage,
            $perPage,
        );

        return new LengthAwarePaginator(
            items: $pageEntries,
            total: count($entries),
            perPage: $perPage,
            currentPage: $currentPage,
            options: [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
            ],
        );
    }

    /**
     * Returns the newest normalized events matching safe administrator filters.
     *
     * @return list<array{type: string, subject: string, characterName: string|null, status: string, failureCode: string|null, contextSnapshot: array<string, mixed>, beforeSnapshot: array<string, mixed>|null, afterSnapshot: array<string, mixed>|null, occurredAt: string, occurredAtDisplay: string}>
     */
    public function latest(
        ?int $limit = 100,
        ?string $type = null,
        ?string $status = null,
        ?string $search = null,
        ?DateTimeInterface $dateFrom = null,
        ?DateTimeInterface $dateTo = null,
    ): array {
        $entries = [];

        foreach (self::OPERATION_SOURCES as $source) {
            if ($type !== null && $source['type'] !== $type) {
                continue;
            }

            $records = $this->records(
                model: $source['model'],
                limit: $limit,
                dateFrom: $dateFrom,
                dateTo: $dateTo,
            );

            foreach ($records as $record) {
                $entries[] = $this->operationEntry(
                    record: $record,
                    type: $source['type'],
                    contextColumns: $source['context'],
                );
            }
        }

        if ($type === null || $type === 'game_currency_rate') {
            foreach ($this->records(GameCurrencyExchangeRateRevision::class, $limit, $dateFrom, $dateTo) as $revision) {
                $entries[] = new AuditLogEntry(
                    type: 'game_currency_rate', subject: (string) $revision->game_currency_exchange_rate_id,
                    characterName: null, status: 'completed', failureCode: null,
                    contextSnapshot: ['administrator_id' => $revision->administrator_id, 'revision' => $revision->revision],
                    beforeSnapshot: $revision->before_snapshot, afterSnapshot: $revision->snapshot,
                    occurredAt: $this->occurredAt($revision),
                );
            }
        }

        if ($type === null || $type === 'reset_profile') {
            $revisions = $this->records(ResetProfileRevision::class, $limit, $dateFrom, $dateTo);

            foreach ($revisions as $revision) {
                $entries[] = $this->revisionEntry($revision);
            }
        }

        if ($type === null || $type === 'game_master_identity') {
            $identityRevisions = $this->records(AdministratorIdentityRevision::class, $limit, $dateFrom, $dateTo);

            foreach ($identityRevisions as $identityRevision) {
                $entries[] = $this->identityRevisionEntry($identityRevision);
            }
        }

        if ($type === null || $type === 'news_content') {
            $newsRevisions = $this->records(NewsPostRevision::class, $limit, $dateFrom, $dateTo);

            foreach ($newsRevisions as $newsRevision) {
                $entries[] = $this->contentRevisionEntry(
                    revision: $newsRevision,
                    type: 'news_content',
                    subjectPrefix: 'content:news:',
                    contentKey: 'news_post_id',
                );
            }
        }

        if ($type === null || $type === 'download_content') {
            $downloadRevisions = $this->records(DownloadRevision::class, $limit, $dateFrom, $dateTo);

            foreach ($downloadRevisions as $downloadRevision) {
                $entries[] = $this->contentRevisionEntry(
                    revision: $downloadRevision,
                    type: 'download_content',
                    subjectPrefix: 'content:download:',
                    contentKey: 'download_id',
                );
            }
        }

        if ($type === null || $type === 'wallet_adjustment') {
            $walletTransactions = $this->records(WalletTransaction::class, $limit, $dateFrom, $dateTo);

            foreach ($walletTransactions as $walletTransaction) {
                $entries[] = $this->walletTransactionEntry($walletTransaction);
            }
        }

        if ($type === null || $type === 'market_recovery') {
            $marketActions = $this->records(MarketAdminAction::class, $limit, $dateFrom, $dateTo);

            foreach ($marketActions as $marketAction) {
                $entries[] = $this->marketActionEntry($marketAction);
            }
        }

        if ($type === null || $type === 'item_custody') {
            $storedItems = $this->records(WebStorageItem::class, $limit, $dateFrom, $dateTo);

            foreach ($storedItems as $storedItem) {
                $entries[] = $this->webStorageEntry($storedItem);
            }
        }

        if ($type === null || $type === 'zen_bank') {
            $zenOperations = $this->records(ZenBankOperation::class, $limit, $dateFrom, $dateTo);

            foreach ($zenOperations as $zenOperation) {
                $entries[] = $this->zenBankEntry($zenOperation);
            }
        }

        if ($type === null || $type === 'economy_recovery') {
            $recoveryActions = $this->records(EconomyRecoveryAction::class, $limit, $dateFrom, $dateTo);

            foreach ($recoveryActions as $recoveryAction) {
                $entries[] = $this->economyRecoveryEntry($recoveryAction);
            }
        }

        if ($type === null || $type === 'vote_reward') {
            $voteClaims = $this->records(VoteClaim::class, $limit, $dateFrom, $dateTo);

            foreach ($voteClaims as $voteClaim) {
                $entries[] = $this->voteClaimEntry($voteClaim);
            }
        }

        if ($type === null || $type === 'friend_invite') {
            foreach ($this->records(Referral::class, $limit, $dateFrom, $dateTo) as $referral) {
                $entries[] = $this->friendInviteEntry($referral);
            }
        }

        if ($type === null || $type === 'welcome_bonus') {
            foreach ($this->records(WelcomeBonus::class, $limit, $dateFrom, $dateTo) as $welcomeBonus) {
                $entries[] = $this->welcomeBonusEntry($welcomeBonus);
            }
        }

        if ($type === null || $type === 'invite_settings') {
            foreach ($this->records(ReferralSettingRevision::class, $limit, $dateFrom, $dateTo) as $settingRevision) {
                $entries[] = $this->inviteSettingEntry($settingRevision);
            }
        }

        if ($type === null || $type === 'module_profile') {
            $moduleRevisions = $this->records(ModuleProfileRevision::class, $limit, $dateFrom, $dateTo);

            foreach ($moduleRevisions as $moduleRevision) {
                $entries[] = $this->moduleProfileEntry($moduleRevision);
            }
        }

        if ($type === null || $type === 'website_settings') {
            $websiteRevisions = $this->records(WebsiteSettingRevision::class, $limit, $dateFrom, $dateTo);

            foreach ($websiteRevisions as $websiteRevision) {
                $entries[] = $this->websiteSettingEntry($websiteRevision);
            }
        }

        if ($type === null || $type === 'event_schedule') {
            $eventRevisions = $this->records(EventScheduleEntryRevision::class, $limit, $dateFrom, $dateTo);

            foreach ($eventRevisions as $eventRevision) {
                $entries[] = $this->eventScheduleEntry($eventRevision);
            }
        }

        if ($type === null || $type === 'hall_of_fame') {
            $hallOfFameRevisions = $this->records(HallOfFameRevision::class, $limit, $dateFrom, $dateTo);

            foreach ($hallOfFameRevisions as $hallOfFameRevision) {
                $entries[] = $this->hallOfFameEntry($hallOfFameRevision);
            }
        }

        if ($type === null || $type === 'item_grant') {
            $itemGrants = $this->records(ItemGrantOperation::class, $limit, $dateFrom, $dateTo);

            foreach ($itemGrants as $itemGrant) {
                $entries[] = $this->itemGrantEntry($itemGrant);
            }
        }

        $filteredEntries = array_filter(
            $entries,
            fn (AuditLogEntry $entry): bool => $this->matchesFilters(
                entry: $entry,
                status: $status,
                search: $search,
            ),
        );

        usort(
            $filteredEntries,
            fn (AuditLogEntry $left, AuditLogEntry $right): int => $right->occurredAt <=> $left->occurredAt,
        );

        $latestEntries = $limit === null
            ? $filteredEntries
            : array_slice($filteredEntries, 0, $limit);
        $results = [];

        foreach ($latestEntries as $entry) {
            $results[] = $entry->toArray();
        }

        return $results;
    }

    /**
     * Normalizes one character or account operation model.
     *
     * @param  list<string>  $contextColumns
     */
    private function operationEntry(Model $record, string $type, array $contextColumns): AuditLogEntry
    {
        $statusAttribute = $record->getAttribute('status');
        $status = $statusAttribute instanceof BackedEnum
            ? (string) $statusAttribute->value
            : (string) $statusAttribute;
        $characterName = $record->getAttribute('character_name');
        $failureCode = $record->getAttribute('failure_code');
        $accountId = $record->getAttribute('account_id');
        $targetIdentifier = $record->getAttribute('target_identifier');
        $subject = is_string($accountId) && $accountId !== ''
            ? $accountId
            : (string) $targetIdentifier;

        return new AuditLogEntry(
            type: $type,
            subject: $subject,
            characterName: is_string($characterName) ? $characterName : null,
            status: $status,
            failureCode: is_string($failureCode) ? $failureCode : null,
            contextSnapshot: $this->contextSnapshot($record, $contextColumns),
            beforeSnapshot: $this->nullableSnapshot($record, 'before_snapshot'),
            afterSnapshot: $this->nullableSnapshot($record, 'after_snapshot'),
            occurredAt: $this->occurredAt($record),
        );
    }

    /**
     * Normalizes one reset policy revision as a completed administrator event.
     */
    private function revisionEntry(ResetProfileRevision $revision): AuditLogEntry
    {
        $administratorId = $revision->changed_by_administrator_id;
        $subject = $administratorId === null
            ? 'system'
            : 'admin:'.$administratorId;

        return new AuditLogEntry(
            type: 'reset_profile',
            subject: $subject,
            characterName: null,
            status: 'completed',
            failureCode: null,
            contextSnapshot: [
                'revision' => $revision->revision,
            ],
            beforeSnapshot: $revision->before_snapshot,
            afterSnapshot: $revision->after_snapshot,
            occurredAt: $this->occurredAt($revision),
        );
    }

    /**
     * Normalizes one password-free Game Master identity revision.
     */
    private function identityRevisionEntry(
        AdministratorIdentityRevision $revision,
    ): AuditLogEntry {
        $targetAdministratorId = $revision->target_administrator_id;
        $subject = $targetAdministratorId === null
            ? 'gm:deleted'
            : 'gm:'.$targetAdministratorId;

        return new AuditLogEntry(
            type: 'game_master_identity',
            subject: $subject,
            characterName: null,
            status: 'completed',
            failureCode: null,
            contextSnapshot: [
                'action' => $revision->action,
                'changed_by_administrator_id' => $revision->changed_by_administrator_id,
            ],
            beforeSnapshot: $revision->before_snapshot,
            afterSnapshot: $revision->after_snapshot,
            occurredAt: $this->occurredAt($revision),
        );
    }

    /**
     * Normalizes one immutable public-content revision for the shared audit view.
     */
    private function contentRevisionEntry(
        Model $revision,
        string $type,
        string $subjectPrefix,
        string $contentKey,
    ): AuditLogEntry {
        $contentId = $revision->getAttribute($contentKey);
        $administratorId = $revision->getAttribute('administrator_id');
        $action = $revision->getAttribute('action');
        $snapshot = $this->nullableSnapshot($revision, 'snapshot');

        return new AuditLogEntry(
            type: $type,
            subject: $subjectPrefix.$contentId,
            characterName: null,
            status: 'completed',
            failureCode: null,
            contextSnapshot: [
                'action' => $action,
                'administrator_id' => $administratorId,
            ],
            beforeSnapshot: null,
            afterSnapshot: $snapshot,
            occurredAt: $this->occurredAt($revision),
        );
    }

    /**
     * Normalizes one append-only wallet transaction for the shared audit view.
     */
    private function walletTransactionEntry(
        WalletTransaction $transaction,
    ): AuditLogEntry {
        return new AuditLogEntry(
            type: 'wallet_adjustment',
            subject: $transaction->account_id,
            characterName: null,
            status: 'completed',
            failureCode: null,
            contextSnapshot: [
                'currency' => $transaction->currency->value,
                'type' => $transaction->type->value,
                'amount' => $transaction->amount,
                'reason' => $transaction->reason,
                'performed_by_administrator_id' => $transaction->performed_by_administrator_id,
            ],
            beforeSnapshot: [
                'balance' => $transaction->balance_before,
            ],
            afterSnapshot: [
                'balance' => $transaction->balance_after,
            ],
            occurredAt: $this->occurredAt($transaction),
        );
    }

    /**
     * Normalizes one immutable administrator market recovery action.
     */
    private function marketActionEntry(MarketAdminAction $action): AuditLogEntry
    {
        return new AuditLogEntry(
            type: 'market_recovery',
            subject: 'market:'.$action->market_listing_id,
            characterName: null,
            status: $action->outcome,
            failureCode: $action->failure_code,
            contextSnapshot: array_merge(
                $action->context_snapshot ?? [],
                [
                    'action' => $action->action,
                    'administrator_id' => $action->administrator_id,
                ],
            ),
            beforeSnapshot: [
                'status' => $action->before_status,
            ],
            afterSnapshot: [
                'status' => $action->after_status,
            ],
            occurredAt: $this->occurredAt($action),
        );
    }

    /**
     * Normalizes one exact-item custody lifecycle for the shared audit view.
     */
    private function webStorageEntry(WebStorageItem $item): AuditLogEntry
    {
        $status = match ($item->status) {
            WebStorageItemStatus::Storing,
            WebStorageItemStatus::WithdrawalPending => 'pending',
            WebStorageItemStatus::Failed => 'failed',
            WebStorageItemStatus::Available,
            WebStorageItemStatus::Withdrawn => 'completed',
        };

        return new AuditLogEntry(
            type: 'item_custody',
            subject: $item->account_id,
            characterName: $item->source_character_name,
            status: $status,
            failureCode: $item->last_sync_error,
            contextSnapshot: [
                'public_id' => $item->public_id,
                'item_code' => $item->item_snapshot['code'] ?? null,
                'item_name' => $item->item_snapshot['name'] ?? null,
                'item_fingerprint' => $item->item_fingerprint,
                'sync_attempts' => $item->sync_attempts,
            ],
            beforeSnapshot: [
                'vault' => $item->source_vault,
                'slot' => $item->source_slot,
            ],
            afterSnapshot: [
                'status' => $item->status->value,
                'stored_at' => $item->stored_at?->toIso8601String(),
                'withdrawn_at' => $item->withdrawn_at?->toIso8601String(),
            ],
            occurredAt: $this->occurredAt($item),
        );
    }

    /**
     * Normalizes one recoverable Zen ledger transfer for the shared audit view.
     */
    private function zenBankEntry(ZenBankOperation $operation): AuditLogEntry
    {
        $status = match ($operation->status) {
            ZenBankOperationStatus::Pending => 'pending',
            ZenBankOperationStatus::Completed => 'completed',
            ZenBankOperationStatus::Conflict => 'failed',
        };

        return new AuditLogEntry(
            type: 'zen_bank',
            subject: $operation->account_id,
            characterName: $operation->character_name,
            status: $status,
            failureCode: $operation->last_sync_error,
            contextSnapshot: [
                'public_id' => $operation->public_id,
                'type' => $operation->type->value,
                'amount' => $operation->amount,
                'sync_attempts' => $operation->sync_attempts,
            ],
            beforeSnapshot: [
                'game_zen' => $operation->before_game_zen,
                'bank_balance' => $operation->before_bank_balance,
            ],
            afterSnapshot: [
                'game_zen' => $operation->after_game_zen,
                'bank_balance' => $operation->after_bank_balance,
            ],
            occurredAt: $this->occurredAt($operation),
        );
    }

    /**
     * Normalizes one immutable administrator economy recovery action.
     */
    private function economyRecoveryEntry(EconomyRecoveryAction $action): AuditLogEntry
    {
        return new AuditLogEntry(
            type: 'economy_recovery',
            subject: $action->subject_type.':'.$action->subject_public_id,
            characterName: null,
            status: $action->outcome,
            failureCode: $action->failure_code,
            contextSnapshot: array_merge(
                $action->context_snapshot ?? [],
                [
                    'action' => $action->action,
                    'account_id' => $action->account_id,
                    'administrator_id' => $action->administrator_id,
                ],
            ),
            beforeSnapshot: ['status' => $action->before_status],
            afterSnapshot: ['status' => $action->after_status],
            occurredAt: $this->occurredAt($action),
        );
    }

    /**
     * Normalizes one manually reviewed vote claim and both reward ledger outcomes.
     */
    private function voteClaimEntry(VoteClaim $claim): AuditLogEntry
    {
        return new AuditLogEntry(
            type: 'vote_reward',
            subject: $claim->account_id,
            characterName: null,
            status: $claim->status->value,
            failureCode: $claim->rejection_reason,
            contextSnapshot: [
                'vote_site_id' => $claim->vote_site_id,
                'reward_credits' => $claim->reward_credits,
                'reward_zen' => $claim->reward_zen,
                'wallet_transaction_id' => $claim->wallet_transaction_id,
                'reviewed_by_administrator_id' => $claim->reviewed_by_administrator_id,
            ],
            beforeSnapshot: [
                'zen_balance' => $claim->zen_balance_before,
            ],
            afterSnapshot: [
                'zen_balance' => $claim->zen_balance_after,
            ],
            occurredAt: $this->occurredAt($claim),
        );
    }

    /**
     * Normalizes one friend invite with both payouts and any manual refusal.
     */
    private function friendInviteEntry(Referral $referral): AuditLogEntry
    {
        return new AuditLogEntry(
            type: 'friend_invite',
            subject: $referral->referrer_account_id.' → '.$referral->invited_account_id,
            characterName: null,
            status: $this->inviteAuditStatus($referral->status),
            failureCode: $referral->rejection_reason?->value,
            contextSnapshot: [
                'review_note' => $referral->review_note,
                'reviewed_by_administrator_id' => $referral->reviewed_by_administrator_id,
                'settings' => $referral->settings_snapshot,
            ],
            beforeSnapshot: null,
            afterSnapshot: [
                'status' => $referral->status->value,
                'referrer_credits' => $referral->referrer_credits,
                'invited_credits' => $referral->invited_credits,
                'referrer_wallet_transaction_id' => $referral->referrer_wallet_transaction_id,
                'invited_wallet_transaction_id' => $referral->invited_wallet_transaction_id,
                'paid_at' => $referral->paid_at?->toIso8601String(),
                'rejected_at' => $referral->rejected_at?->toIso8601String(),
            ],
            occurredAt: $this->occurredAt($referral),
        );
    }

    /**
     * Normalizes one welcome bonus with its payout and any manual refusal.
     */
    private function welcomeBonusEntry(WelcomeBonus $bonus): AuditLogEntry
    {
        return new AuditLogEntry(
            type: 'welcome_bonus',
            subject: $bonus->account_id,
            characterName: null,
            status: $this->inviteAuditStatus($bonus->status),
            failureCode: $bonus->rejection_reason?->value,
            contextSnapshot: [
                'review_note' => $bonus->review_note,
                'reviewed_by_administrator_id' => $bonus->reviewed_by_administrator_id,
                'settings' => $bonus->settings_snapshot,
            ],
            beforeSnapshot: null,
            afterSnapshot: [
                'status' => $bonus->status->value,
                'credits' => $bonus->credits,
                'wallet_transaction_id' => $bonus->wallet_transaction_id,
                'paid_at' => $bonus->paid_at?->toIso8601String(),
                'rejected_at' => $bonus->rejected_at?->toIso8601String(),
            ],
            occurredAt: $this->occurredAt($bonus),
        );
    }

    /**
     * Normalizes one immutable invite-policy revision.
     */
    private function inviteSettingEntry(ReferralSettingRevision $revision): AuditLogEntry
    {
        return new AuditLogEntry(
            type: 'invite_settings',
            subject: 'invite-settings:'.$revision->revision,
            characterName: null,
            status: 'completed',
            failureCode: null,
            contextSnapshot: [
                'revision' => $revision->revision,
                'changed_by_administrator_id' => $revision->changed_by_administrator_id,
            ],
            beforeSnapshot: $revision->before_snapshot,
            afterSnapshot: $revision->after_snapshot,
            occurredAt: $this->occurredAt($revision),
        );
    }

    /**
     * Maps an invite payout state to the shared audit status filter.
     */
    private function inviteAuditStatus(InviteRewardStatus $status): string
    {
        return match ($status) {
            InviteRewardStatus::Pending, InviteRewardStatus::Paying => 'pending',
            InviteRewardStatus::Paid => 'completed',
            InviteRewardStatus::Rejected => 'failed',
        };
    }

    /**
     * Normalizes one immutable module availability revision.
     */
    private function moduleProfileEntry(ModuleProfileRevision $revision): AuditLogEntry
    {
        return new AuditLogEntry(
            type: 'module_profile',
            subject: 'module-profile:'.$revision->module_profile_id,
            characterName: null,
            status: 'completed',
            failureCode: null,
            contextSnapshot: [
                'revision' => $revision->revision,
                'changed_by_administrator_id' => $revision->changed_by_administrator_id,
            ],
            beforeSnapshot: $revision->before_snapshot,
            afterSnapshot: $revision->after_snapshot,
            occurredAt: $this->occurredAt($revision),
        );
    }

    /**
     * Normalizes one immutable website branding and search metadata revision.
     */
    private function websiteSettingEntry(WebsiteSettingRevision $revision): AuditLogEntry
    {
        return new AuditLogEntry(
            type: 'website_settings',
            subject: 'website-settings:'.$revision->website_setting_id,
            characterName: null,
            status: 'completed',
            failureCode: null,
            contextSnapshot: [
                'revision' => $revision->revision,
                'changed_by_administrator_id' => $revision->changed_by_administrator_id,
            ],
            beforeSnapshot: $revision->before_snapshot,
            afterSnapshot: $revision->after_snapshot,
            occurredAt: $this->occurredAt($revision),
        );
    }

    /**
     * Normalizes one immutable event schedule revision.
     */
    private function eventScheduleEntry(EventScheduleEntryRevision $revision): AuditLogEntry
    {
        return new AuditLogEntry(
            type: 'event_schedule',
            subject: 'event-schedule:'.$revision->event_schedule_entry_id,
            characterName: null,
            status: 'completed',
            failureCode: null,
            contextSnapshot: [
                'action' => $revision->action,
                'revision' => $revision->revision,
                'changed_by_administrator_id' => $revision->changed_by_administrator_id,
            ],
            beforeSnapshot: $revision->before_snapshot,
            afterSnapshot: $revision->after_snapshot,
            occurredAt: $this->occurredAt($revision),
        );
    }

    /**
     * Normalizes one immutable Hall of Fame period revision.
     */
    private function hallOfFameEntry(HallOfFameRevision $revision): AuditLogEntry
    {
        return new AuditLogEntry(
            type: 'hall_of_fame',
            subject: 'hall-of-fame:'.$revision->hall_of_fame_period_id,
            characterName: null,
            status: 'completed',
            failureCode: null,
            contextSnapshot: [
                'action' => $revision->action,
                'changed_by_administrator_id' => $revision->changed_by_administrator_id,
            ],
            beforeSnapshot: $revision->before_snapshot,
            afterSnapshot: $revision->after_snapshot,
            occurredAt: $this->occurredAt($revision),
        );
    }

    /**
     * Normalizes one administrator warehouse item grant without exposing raw bytes.
     */
    private function itemGrantEntry(ItemGrantOperation $operation): AuditLogEntry
    {
        return new AuditLogEntry(
            type: 'item_grant',
            subject: $operation->account_id,
            characterName: null,
            status: $operation->status->value,
            failureCode: $operation->failure_code,
            contextSnapshot: $operation->context_snapshot,
            beforeSnapshot: $operation->before_snapshot,
            afterSnapshot: $operation->after_snapshot,
            occurredAt: $this->occurredAt($operation),
        );
    }

    /**
     * Collects named operation context snapshots without flattening their meaning.
     *
     * @param  list<string>  $columns
     * @return array<string, mixed>
     */
    private function contextSnapshot(Model $record, array $columns): array
    {
        $context = [];

        foreach ($columns as $column) {
            $snapshot = $record->getAttribute($column);

            if (is_array($snapshot)) {
                $context[$column] = $snapshot;
            }
        }

        return $context;
    }

    /**
     * Returns one nullable structured audit snapshot.
     *
     * @return array<string, mixed>|null
     */
    private function nullableSnapshot(Model $record, string $column): ?array
    {
        $snapshot = $record->getAttribute($column);

        return is_array($snapshot) ? $snapshot : null;
    }

    /**
     * Loads one audit source with shared date boundaries and deterministic ordering.
     *
     * @param  class-string<Model>  $model
     * @return Collection<int, Model>
     */
    private function records(
        string $model,
        ?int $limit,
        ?DateTimeInterface $dateFrom,
        ?DateTimeInterface $dateTo,
    ): Collection {
        $query = $model::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($dateFrom !== null) {
            $query->where('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $query->where('created_at', '<=', $dateTo);
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * Returns the immutable creation time required for cross-table sorting.
     */
    private function occurredAt(Model $record): DateTimeImmutable
    {
        $createdAt = $record->getAttribute('created_at');

        if (! $createdAt instanceof DateTimeInterface) {
            throw new LogicException('Audit records must expose a valid creation timestamp.');
        }

        return DateTimeImmutable::createFromInterface($createdAt);
    }

    /**
     * Applies status and free-text filters after normalizing heterogeneous tables.
     */
    private function matchesFilters(
        AuditLogEntry $entry,
        ?string $status,
        ?string $search,
    ): bool {
        if ($status !== null && $entry->status !== $status) {
            return false;
        }

        if ($search === null || $search === '') {
            return true;
        }

        $searchableText = implode(' ', array_filter([
            $entry->type,
            $entry->subject,
            $entry->characterName,
            $entry->failureCode,
        ]));

        return Str::contains(
            Str::lower($searchableText),
            Str::lower($search),
        );
    }
}
