<?php

namespace App\Http\Requests\Admin;

use App\CharacterEdit\CharacterEditChanges;
use App\CharacterEdit\CharacterEditSnapshot;
use App\Models\Administrator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Authorizes and validates one idempotent administrator character edit request.
 */
final class EditCharacterRequest extends FormRequest
{
    /**
     * Allows only authenticated application administrator identities.
     */
    public function authorize(): bool
    {
        return $this->user('admin') instanceof Administrator;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Range limits are enforced again, per class, inside the transactional repository.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'characterName' => ['required', 'string', 'min:3', 'max:10', 'regex:/\A[A-Za-z0-9_-]+\z/'],
            'classCode' => ['nullable', 'integer', 'min:0', 'max:255'],
            'level' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'levelUpPoints' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'stats' => ['nullable', 'array'],
            'stats.*' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'pkLevel' => ['nullable', 'integer', 'min:0', 'max:255'],
            'pkCount' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'pkTime' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'zen' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'resets' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'grandResets' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'idempotencyKey' => ['required', 'uuid'],
        ];
    }

    /**
     * Returns the validated legacy character name.
     */
    public function characterName(): string
    {
        return (string) $this->validated('characterName');
    }

    /**
     * Returns the validated administrator reason without surrounding whitespace.
     */
    public function editReason(): string
    {
        return trim((string) $this->validated('reason'));
    }

    /**
     * Returns the validated client operation identifier.
     */
    public function idempotencyKey(): string
    {
        return (string) $this->validated('idempotencyKey');
    }

    /**
     * Builds the overwrite set from the submitted values that differ from the current character.
     */
    public function changesAgainst(CharacterEditSnapshot $current): CharacterEditChanges
    {
        $changedStats = [];
        $submittedStats = $this->validated('stats') ?? [];

        foreach ($submittedStats as $statKey => $submittedValue) {
            $currentValue = $current->stats[$statKey] ?? null;

            if ($submittedValue === null || (int) $submittedValue === $currentValue) {
                continue;
            }

            $changedStats[(string) $statKey] = (int) $submittedValue;
        }

        return new CharacterEditChanges(
            classCode: $this->changedValue('classCode', $current->classCode),
            level: $this->changedValue('level', $current->level),
            levelUpPoints: $this->changedValue('levelUpPoints', $current->levelUpPoints),
            stats: $changedStats,
            pkLevel: $this->changedValue('pkLevel', $current->pkLevel),
            pkCount: $this->changedValue('pkCount', $current->pkCount),
            pkTime: $this->changedValue('pkTime', $current->pkTime),
            zen: $this->changedValue('zen', $current->zen),
            resets: $this->changedValue('resets', $current->resets),
            grandResets: $this->changedValue('grandResets', $current->grandResets),
        );
    }

    /**
     * Returns the submitted integer only when it is present and differs from the current value.
     */
    private function changedValue(string $field, int $currentValue): ?int
    {
        $submittedValue = $this->validated($field);

        if ($submittedValue === null || (int) $submittedValue === $currentValue) {
            return null;
        }

        return (int) $submittedValue;
    }
}
