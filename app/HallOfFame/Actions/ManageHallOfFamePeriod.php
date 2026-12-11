<?php

namespace App\HallOfFame\Actions;

use App\Models\Administrator;
use App\Models\HallOfFameEntry;
use App\Models\HallOfFamePeriod;
use App\Models\HallOfFameRevision;
use Illuminate\Database\DatabaseManager;

/**
 * Creates, updates and deletes Hall of Fame periods with an immutable audit revision each time.
 */
final readonly class ManageHallOfFamePeriod
{
    /**
     * Creates the action with Laravel's application database manager.
     */
    public function __construct(
        private DatabaseManager $database,
    ) {}

    /**
     * Saves one period and replaces its ordered heroes in a single transaction.
     *
     * @param  list<string>  $characterNames  Hero names ordered from first place downwards.
     */
    public function save(
        string $dateFrom,
        string $dateTo,
        array $characterNames,
        Administrator $administrator,
        ?HallOfFamePeriod $period = null,
    ): HallOfFamePeriod {
        return $this->database->transaction(function () use (
            $dateFrom,
            $dateTo,
            $characterNames,
            $administrator,
            $period,
        ): HallOfFamePeriod {
            $lockedPeriod = $period === null
                ? null
                : HallOfFamePeriod::query()->lockForUpdate()->findOrFail($period->getKey());
            $beforeSnapshot = $lockedPeriod === null ? null : $this->snapshot($lockedPeriod);

            if ($lockedPeriod === null) {
                $lockedPeriod = HallOfFamePeriod::query()->create([
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ]);
            } else {
                $lockedPeriod->update([
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ]);
                $lockedPeriod->entries()->delete();
            }

            foreach (array_values($characterNames) as $index => $characterName) {
                HallOfFameEntry::query()->create([
                    'hall_of_fame_period_id' => $lockedPeriod->getKey(),
                    'position' => $index + 1,
                    'character_name' => $characterName,
                ]);
            }

            HallOfFameRevision::query()->create([
                'hall_of_fame_period_id' => $lockedPeriod->getKey(),
                'action' => $beforeSnapshot === null ? 'created' : 'updated',
                'before_snapshot' => $beforeSnapshot,
                'after_snapshot' => $this->snapshot($lockedPeriod->refresh()),
                'changed_by_administrator_id' => $administrator->getKey(),
            ]);

            return $lockedPeriod;
        });
    }

    /**
     * Deletes one period and keeps its last state in the audit trail.
     */
    public function delete(HallOfFamePeriod $period, Administrator $administrator): void
    {
        $this->database->transaction(function () use ($period, $administrator): void {
            $lockedPeriod = HallOfFamePeriod::query()->lockForUpdate()->findOrFail($period->getKey());

            HallOfFameRevision::query()->create([
                'hall_of_fame_period_id' => $lockedPeriod->getKey(),
                'action' => 'deleted',
                'before_snapshot' => $this->snapshot($lockedPeriod),
                'after_snapshot' => null,
                'changed_by_administrator_id' => $administrator->getKey(),
            ]);

            $lockedPeriod->delete();
        });
    }

    /**
     * Serializes one period and its ordered heroes for the audit trail.
     *
     * @return array{date_from: string, date_to: string, heroes: list<string>}
     */
    private function snapshot(HallOfFamePeriod $period): array
    {
        return [
            'date_from' => $period->date_from->toDateString(),
            'date_to' => $period->date_to->toDateString(),
            'heroes' => $period->entries()->pluck('character_name')->all(),
        ];
    }
}
