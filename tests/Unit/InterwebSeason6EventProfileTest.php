<?php

namespace Tests\Unit;

use App\Game\Events\EventDefinition;
use App\Game\Rankings\EventRankingEvent;
use App\Game\Versions\Interweb97d99i\Interweb97d99iProfile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Verifies the public timetable of the Interweb Season 6 server against its settings files.
 */
final class InterwebSeason6EventProfileTest extends TestCase
{
    /**
     * Confirms each event repeats as the server's settings say, instead of as MuEMU's timetable.
     */
    #[DataProvider('repeatingEvents')]
    public function test_repeating_events_follow_the_server_settings(string $key, string $firstTime, int $everyMinutes): void
    {
        $event = $this->events()[$key];

        $this->assertSame($firstTime, $event['interval_anchor']);
        $this->assertSame($everyMinutes, $event['interval_minutes']);
    }

    /**
     * Lists FIRST_MINUTE and EVERY_MINUTES of the server's config/settings/events.
     *
     * @return array<string, array{string, string, int}>
     */
    public static function repeatingEvents(): array
    {
        return [
            'Devil Square' => ['devil-square', '00:00', 240],
            'Blood Castle' => ['blood-castle', '01:00', 240],
            'Chaos Castle' => ['chaos-castle', '02:00', 240],
            'Illusion Temple' => ['illusion-temple', '03:30', 240],
            'Golden invasion' => ['golden-invasion', '00:30', 240],
            'Red Dragon' => ['red-dragon-invasion', '01:30', 240],
            'White Wizard' => ['white-wizard-invasion', '02:30', 240],
            'Attack' => ['golden-titan-death-king', '00:00', 60],
        ];
    }

    /**
     * Confirms every entry is readable by the site, has its source, and events without a sure time are not timed.
     */
    public function test_every_entry_names_its_source_and_conditional_battles_have_no_clock_time(): void
    {
        $events = $this->events();
        $activities = config('game_events.profiles.interweb_season_6.activities');

        $this->assertCount(27, $events);

        foreach ($events as $event) {
            $definition = EventDefinition::fromConfiguration($event);

            $this->assertTrue($definition->enabled);
            $this->assertStringContainsString('config/', $definition->source);
        }

        $this->assertArrayNotHasKey('kanturu', $events);
        $this->assertArrayNotHasKey('moss-merchant', $events);
        $this->assertContains('kanturu', array_column($activities, 'key'));
        $this->assertContains('raklion', array_column($activities, 'key'));
    }

    /**
     * Confirms the new Season 6 contest events did not join the 97d+99i board.
     */
    public function test_97d99i_event_board_is_unchanged(): void
    {
        $board = (new Interweb97d99iProfile)->capabilities()->publicEventBoard();

        $this->assertCount(12, $board);
        $this->assertNotContains(EventRankingEvent::ChaosCastle, $board);
        $this->assertNotContains(EventRankingEvent::IllusionTemple, $board);
        $this->assertSame(EventRankingEvent::BloodCastle, $board[0]);
    }

    /**
     * Returns the configured events by key.
     *
     * @return array<string, array<string, mixed>>
     */
    private function events(): array
    {
        return array_column(config('game_events.profiles.interweb_season_6.events'), null, 'key');
    }
}
