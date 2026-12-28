<?php

namespace Database\Factories;

use App\Models\Poll;
use App\Models\PollOption;
use App\Polls\PollRequirementType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds account polls for tests.
 *
 * @extends Factory<Poll>
 */
class PollFactory extends Factory
{
    /**
     * Define the model's default state: an active poll open to every level.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'question_en' => rtrim(fake()->sentence(), '.').'?',
            'question_bg' => null,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addWeek(),
            'closed_at' => null,
            'requirement_type' => PollRequirementType::Level,
            'requirement_value' => 1,
        ];
    }

    /**
     * Adds answers in order, one per label.
     *
     * @param  list<string>  $labels
     */
    public function withOptions(array $labels = ['Yes', 'No']): static
    {
        return $this->afterCreating(function (Poll $poll) use ($labels): void {
            foreach ($labels as $index => $label) {
                PollOption::factory()->create([
                    'poll_id' => $poll->getKey(),
                    'position' => $index + 1,
                    'label_en' => $label,
                ]);
            }
        });
    }

    /**
     * Marks the poll as closed by an administrator.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'closed_at' => now()->subMinute(),
        ]);
    }

    /**
     * Requires one character with at least the given level or resets.
     */
    public function requiring(PollRequirementType $type, int $minimum): static
    {
        return $this->state(fn (array $attributes): array => [
            'requirement_type' => $type,
            'requirement_value' => $minimum,
        ]);
    }
}
