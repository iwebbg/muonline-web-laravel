<?php

namespace App\CharacterEdit\Actions;

use App\Admin\Authorization\AdministratorPermission;
use App\CharacterEdit\CharacterEditBlockReason;
use App\CharacterEdit\CharacterEditChanges;
use App\CharacterEdit\CharacterEditResult;
use App\CharacterEdit\Exceptions\CharacterEditRejected;
use App\Game\Contracts\CharacterEditRepository;
use App\Game\Operations\CharacterOperationStatus;
use App\Models\Administrator;
use App\Models\CharacterEditOperation;
use Throwable;

/**
 * Coordinates permission checks, idempotency and auditing for administrator character edits.
 */
final readonly class EditGameCharacter
{
    /**
     * Creates the action with its version-specific game write boundary.
     */
    public function __construct(private CharacterEditRepository $characterEditRepository) {}

    /**
     * Executes one at-most-once character edit.
     *
     * Returns null when the same idempotency key was already completed by the same request.
     */
    public function handle(
        Administrator $administrator,
        string $characterName,
        CharacterEditChanges $changes,
        string $reason,
        string $idempotencyKey,
    ): ?CharacterEditResult {
        $this->ensurePermission($administrator);
        $this->ensureGameWritesAreEnabled();

        if ($changes->isEmpty()) {
            throw new CharacterEditRejected(CharacterEditBlockReason::NothingToChange);
        }

        $existingOperation = CharacterEditOperation::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingOperation !== null) {
            $this->ensureReplayMatches($existingOperation, $administrator, $characterName);

            return null;
        }

        $operation = CharacterEditOperation::query()->create([
            'idempotency_key' => $idempotencyKey,
            'administrator_id' => $administrator->getKey(),
            'character_name' => $characterName,
            'status' => CharacterOperationStatus::Pending,
            'reason' => $reason,
            'context_snapshot' => [
                'administrator_id' => $administrator->getKey(),
                'requested_changes' => $changes->toArray(),
                'reason' => $reason,
                'game_version' => (string) config('game.profile.version'),
            ],
        ]);

        try {
            $result = $this->characterEditRepository->apply($characterName, $changes);
        } catch (CharacterEditRejected $exception) {
            $operation->update([
                'status' => CharacterOperationStatus::Failed,
                'failure_code' => $exception->reason->value,
                'completed_at' => now(),
            ]);

            throw $exception;
        } catch (Throwable $exception) {
            $operation->update([
                'status' => CharacterOperationStatus::Failed,
                'failure_code' => 'unexpected_error',
                'completed_at' => now(),
            ]);

            throw $exception;
        }

        $operation->update([
            'account_id' => $result->before->accountId,
            'before_snapshot' => $result->before->editableValues(),
            'after_snapshot' => $result->after->editableValues(),
            'status' => CharacterOperationStatus::Completed,
            'completed_at' => now(),
        ]);

        return $result;
    }

    /**
     * Requires the granular character edit capability.
     */
    private function ensurePermission(Administrator $administrator): void
    {
        if (! $administrator->hasPermission(AdministratorPermission::EditCharacters)) {
            throw new CharacterEditRejected(CharacterEditBlockReason::PermissionDenied, 403);
        }
    }

    /**
     * Rejects mutations unless both explicit game-write flags permit changes.
     */
    private function ensureGameWritesAreEnabled(): void
    {
        $writesEnabled = (bool) config('game.writes_enabled', false);
        $connectionReadOnly = (bool) config('database.connections.game.readonly', true);

        if (! $writesEnabled || $connectionReadOnly) {
            throw new CharacterEditRejected(CharacterEditBlockReason::WritesDisabled, 503);
        }
    }

    /**
     * Accepts a completed duplicate from the same administrator and character, rejecting anything else.
     */
    private function ensureReplayMatches(
        CharacterEditOperation $operation,
        Administrator $administrator,
        string $characterName,
    ): void {
        if (
            $operation->administrator_id !== $administrator->getKey()
            || $operation->character_name !== $characterName
        ) {
            throw new CharacterEditRejected(CharacterEditBlockReason::IdempotencyConflict, 409);
        }

        if ($operation->status !== CharacterOperationStatus::Completed) {
            throw new CharacterEditRejected(CharacterEditBlockReason::OperationInProgress, 409);
        }
    }
}
