<?php

namespace App\Polls\Actions;

use App\Models\Administrator;
use App\Models\Poll;
use App\Models\PollOption;
use App\Polls\PollState;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates or edits one poll together with its answers.
 */
final class SavePoll
{
    /**
     * Saves the poll and its answers in one transaction.
     *
     * A closed poll cannot be edited. Once votes exist the answers stay the
     * same: their wording may be corrected, but none can be added or removed,
     * so no vote ends up on a different answer.
     *
     * @param  array{question_en: string, question_bg: string|null, starts_at: CarbonImmutable, ends_at: CarbonImmutable, requirement_type: string, requirement_value: int}  $attributes
     * @param  list<array{label_en: string, label_bg: string|null}>  $options
     *
     * @throws ValidationException When the poll is closed or voted answers would change.
     */
    public function execute(?Poll $poll, array $attributes, array $options, Administrator $administrator): Poll
    {
        return DB::transaction(function () use ($poll, $attributes, $options, $administrator): Poll {
            if ($poll === null) {
                $poll = Poll::query()->create([
                    ...$attributes,
                    'created_by_administrator_id' => $administrator->getKey(),
                    'updated_by_administrator_id' => $administrator->getKey(),
                ]);

                $this->replaceOptions($poll, $options);

                return $poll;
            }

            $lockedPoll = Poll::query()->lockForUpdate()->findOrFail($poll->getKey());

            if ($lockedPoll->stateAt(CarbonImmutable::now()) === PollState::Closed) {
                throw ValidationException::withMessages([
                    'poll' => __('ui.admin.poll_closed_locked'),
                ]);
            }

            $lockedPoll->update([
                ...$attributes,
                'updated_by_administrator_id' => $administrator->getKey(),
            ]);

            if ($lockedPoll->votes()->exists()) {
                $this->relabelOptions($lockedPoll, $options);
            } else {
                $this->replaceOptions($lockedPoll, $options);
            }

            return $lockedPoll->refresh();
        });
    }

    /**
     * Replaces every answer of a poll that has no votes yet.
     *
     * @param  list<array{label_en: string, label_bg: string|null}>  $options
     */
    private function replaceOptions(Poll $poll, array $options): void
    {
        $poll->options()->delete();

        foreach ($options as $index => $option) {
            PollOption::query()->create([
                'poll_id' => $poll->getKey(),
                'position' => $index + 1,
                'label_en' => $option['label_en'],
                'label_bg' => $option['label_bg'],
            ]);
        }
    }

    /**
     * Corrects the wording of the answers of a voted poll, keeping the same answers.
     *
     * @param  list<array{label_en: string, label_bg: string|null}>  $options
     *
     * @throws ValidationException When the number of answers changes.
     */
    private function relabelOptions(Poll $poll, array $options): void
    {
        $existingOptions = $poll->options()->get()->values();

        if ($existingOptions->count() !== count($options)) {
            throw ValidationException::withMessages([
                'options' => __('ui.admin.poll_options_locked'),
            ]);
        }

        foreach ($existingOptions as $index => $existingOption) {
            $existingOption->update([
                'label_en' => $options[$index]['label_en'],
                'label_bg' => $options[$index]['label_bg'],
            ]);
        }
    }
}
