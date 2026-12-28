<?php

namespace Database\Factories;

use App\Models\PollOption;
use App\Models\PollVote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds cast poll votes for tests.
 *
 * @extends Factory<PollVote>
 */
class PollVoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $option = PollOption::factory()->create();

        return [
            'poll_id' => $option->poll_id,
            'poll_option_id' => $option->getKey(),
            'account_id' => fake()->unique()->regexify('[a-z0-9]{8}'),
        ];
    }
}
