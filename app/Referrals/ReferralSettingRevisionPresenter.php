<?php

namespace App\Referrals;

use App\Models\ReferralSettingRevision;
use Illuminate\Database\Eloquent\Collection;

/**
 * Converts immutable invite-policy snapshots into labelled administrator-facing changes.
 */
final class ReferralSettingRevisionPresenter
{
    /**
     * Presents recent revisions with only the values that changed.
     *
     * @param  Collection<int, ReferralSettingRevision>  $revisions
     * @return list<array{revision: int, createdAt: string, changes: list<array{label: string, before: string, after: string}>}>
     */
    public function present(Collection $revisions): array
    {
        $presentedRevisions = [];

        foreach ($revisions as $revision) {
            $presentedRevisions[] = [
                'revision' => $revision->revision,
                'createdAt' => $revision->created_at?->diffForHumans() ?? '',
                'changes' => $this->changesFor($revision),
            ];
        }

        return $presentedRevisions;
    }

    /**
     * Extracts the changed values from one immutable snapshot pair.
     *
     * @return list<array{label: string, before: string, after: string}>
     */
    private function changesFor(ReferralSettingRevision $revision): array
    {
        $changes = [];

        foreach (array_keys(ReferralSettings::defaults()->toArray()) as $field) {
            $beforeValue = $revision->before_snapshot[$field] ?? null;
            $afterValue = $revision->after_snapshot[$field] ?? null;

            if ($beforeValue === $afterValue) {
                continue;
            }

            $changes[] = [
                'label' => __('ui.invites.admin.fields.'.$field),
                'before' => $this->formatValue($field, $beforeValue),
                'after' => $this->formatValue($field, $afterValue),
            ];
        }

        return $changes;
    }

    /**
     * Formats one stored value for the shared revision panel.
     */
    private function formatValue(string $field, mixed $value): string
    {
        if ($value === null || $value === []) {
            return __('ui.admin.revision_value_not_set');
        }

        if (is_bool($value)) {
            return $value
                ? __('ui.admin.revision_value_enabled')
                : __('ui.admin.revision_value_disabled');
        }

        if ($field === 'welcomeTrigger') {
            return __('ui.invites.admin.triggers.'.$value);
        }

        if ($field === 'contestPrizes') {
            return $this->formatPrizes($value);
        }

        if (is_array($value)) {
            return implode(', ', $value);
        }

        return is_int($value) ? number_format($value) : (string) $value;
    }

    /**
     * Joins the prizes of every place in both languages.
     *
     * @param  list<array{en: string, bg: string}>  $prizes
     */
    private function formatPrizes(array $prizes): string
    {
        $lines = [];

        foreach ($prizes as $index => $prize) {
            $place = $index + 1;
            $lines[] = $place.'. '.$prize['en'].' / '.$prize['bg'];
        }

        return implode('; ', $lines);
    }
}
