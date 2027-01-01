<?php

namespace Tests\Feature;

use App\Game\Events\EventDefinition;
use App\Game\Events\EventProfileReader;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Verifies the Interweb schedule lists the server's automatic events that DarksTeam lacks.
 */
final class InterwebEventScheduleTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Confirms Find, Drop and Race events appear only in the Interweb profile.
     */
    public function test_interweb_schedule_adds_find_drop_and_race_events(): void
    {
        $darksteamKeys = $this->eventKeys('darksteam_97d99i');
        $interwebKeys = $this->eventKeys('interweb_97d99i');

        foreach (['find-event', 'drop-event', 'race-event'] as $eventKey) {
            $this->assertNotContains($eventKey, $darksteamKeys);
            $this->assertContains($eventKey, $interwebKeys);
        }

        $this->assertContains('sky-event', $interwebKeys);
    }

    /**
     * Confirms the Interweb start times follow the server's EventManager schedule.
     */
    public function test_interweb_start_times_follow_the_server_event_manager(): void
    {
        config()->set('game.event_profile', 'interweb_97d99i');
        $times = [];

        foreach ($this->app->make(EventProfileReader::class)->definitions() as $definition) {
            $times[$definition->key] = $definition->times;
        }

        $this->assertSame(['18:00'], $times['find-event']);
        $this->assertSame(['20:00'], $times['drop-event']);
        $this->assertSame(['22:00'], $times['race-event']);
        $this->assertSame(['21:00'], $times['happy-hour']);
        $this->assertSame(['19:00'], $times['happy-hour-evening']);
        $this->assertSame(['12:00'], $times['party-bonus']);
        $this->assertSame(['19:00'], $times['sky-event']);
        $this->assertSame(['15:00'], $times['lucky-jewels']);
        $this->assertSame(['10:00'], $times['lucky-mixes']);
    }

    /**
     * Confirms each newer event has its server start time and a length that includes the countdown.
     */
    #[DataProvider('newServerEvents')]
    public function test_new_events_start_and_last_as_on_the_server(string $eventKey, string $startTime, int $durationMinutes): void
    {
        $this->assertNotContains($eventKey, $this->eventKeys('darksteam_97d99i'));

        $definition = $this->interwebDefinitions()[$eventKey];

        $this->assertTrue($definition->enabled);
        $this->assertSame([$startTime], $definition->times);
        $this->assertSame([], $definition->daysOfWeek);
        $this->assertSame($durationMinutes, $definition->durationMinutes);
    }

    /**
     * Lists the start time and total minutes of events 8 to 15 of the server's event manager.
     *
     * @return array<string, array{string, string, int}>
     */
    public static function newServerEvents(): array
    {
        return [
            'World Boss' => ['world-boss', '20:30', 35],
            'Quiz' => ['quiz', '17:00', 6],
            'Common Goal' => ['common-goal', '08:00', 960],
            'Last Survivor' => ['last-survivor', '21:30', 16],
            'Bounty' => ['bounty', '18:30', 15],
            'Infection' => ['infection', '19:30', 11],
            'Town Defence' => ['town-defence', '22:30', 25],
            'King of the Hill' => ['king-of-the-hill', '23:00', 20],
        ];
    }

    /**
     * Confirms the hourly events follow this server instead of the DarksTeam timetable.
     */
    public function test_hourly_events_follow_the_server_clock(): void
    {
        $definitions = $this->interwebDefinitions();

        $this->assertSame('00:30', $definitions['blood-castle']->intervalAnchor);
        $this->assertSame(60, $definitions['blood-castle']->intervalMinutes);
        $this->assertSame('00:30', $definitions['golden-invasion']->intervalAnchor);
        $this->assertSame(6, $definitions['sky-event']->durationMinutes);
        $this->assertArrayNotHasKey('devil-square', $definitions);

        config()->set('game.event_profile', 'darksteam_97d99i');
        $this->assertContains('devil-square', $this->eventKeys('darksteam_97d99i'));
    }

    /**
     * Confirms events without a true clock time are explained on the events page in both languages.
     */
    public function test_events_page_explains_activities_in_both_languages(): void
    {
        config()->set('game.event_profile', 'interweb_97d99i');

        $this->get('/events')
            ->assertOk()
            ->assertSee('World Boss')
            ->assertSee('Realm-wide')
            ->assertSee('Devil Square')
            ->assertSee('Red Dragon Invasion')
            ->assertSee('Opens once an hour');
        $this->withSession(['locale' => 'bg'])->get('/events')
            ->assertOk()
            ->assertSee('Целият сървър')
            ->assertDontSee('Realm-wide')
            ->assertSee('Отваря веднъж на час');
    }

    /**
     * Confirms the all-day Common Goal never pushes nearer events off the home page while it runs.
     */
    public function test_running_common_goal_does_not_displace_nearer_events(): void
    {
        config()->set('game.event_profile', 'interweb_97d99i');
        config()->set('game.event_home_limit', 3);

        foreach (['08:00', '12:10', '16:40', '22:10'] as $localTime) {
            $this->travelTo("2026-12-17 {$localTime}:00 Europe/Sofia");
            $homeKeys = array_column($this->get('/')->assertOk()->viewData('events'), 'key');

            $this->assertCount(3, $homeKeys);
            $this->assertNotContains('common-goal', $homeKeys, $localTime);
        }
    }

    /**
     * Confirms the website follows the server's own schedule when no event profile is configured.
     */
    public function test_event_profile_defaults_to_the_active_server_profile(): void
    {
        $configuration = $this->gameConfigurationFor('interweb_97d99i');

        $this->assertSame('interweb_97d99i', $configuration['event_profile']);
    }

    /**
     * Confirms a new website of the Season 6 server starts with its real rates and the others keep theirs.
     */
    public function test_new_server_defaults_follow_the_rates_of_the_profile(): void
    {
        $season6Profile = $this->gameConfigurationFor('interweb_season_6')['profile'];
        $this->assertSame('500x', $season6Profile['experience']);
        $this->assertSame('60%', $season6Profile['drop']);

        foreach (['interweb_97d99i', 'darksteam_97d99i', 'muemu_season_6', 'mudevs_season_21'] as $profileKey) {
            $this->assertSame('9999x', $this->gameConfigurationFor($profileKey)['profile']['experience'], $profileKey);
        }
    }

    /**
     * Loads the game configuration as a website with the given server profile and no event profile reads it.
     *
     * @return array<string, mixed>
     */
    private function gameConfigurationFor(string $profileKey): array
    {
        $originalValues = [];

        foreach (['GAME_SERVER_PROFILE' => $profileKey, 'GAME_EVENT_PROFILE' => null] as $name => $value) {
            $originalValues[$name] = $_ENV[$name] ?? null;
            $this->setEnvironmentValue($name, $value);
        }

        try {
            $configuration = require config_path('game.php');
        } finally {
            foreach ($originalValues as $name => $value) {
                $this->setEnvironmentValue($name, $value);
            }
        }

        return $configuration;
    }

    /**
     * Sets or clears one environment value in every source Laravel reads.
     */
    private function setEnvironmentValue(string $name, ?string $value): void
    {
        if ($value === null) {
            unset($_ENV[$name], $_SERVER[$name]);
            putenv($name);

            return;
        }

        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
        putenv($name.'='.$value);
    }

    /**
     * Returns the Interweb definitions indexed by event key.
     *
     * @return array<string, EventDefinition>
     */
    private function interwebDefinitions(): array
    {
        config()->set('game.event_profile', 'interweb_97d99i');
        $definitions = [];

        foreach ($this->app->make(EventProfileReader::class)->definitions() as $definition) {
            $definitions[$definition->key] = $definition;
        }

        return $definitions;
    }

    /**
     * Lists the schedule keys of one configured profile.
     *
     * @return list<string>
     */
    private function eventKeys(string $profileKey): array
    {
        config()->set('game.event_profile', $profileKey);
        $keys = [];

        foreach ($this->app->make(EventProfileReader::class)->definitions() as $definition) {
            $keys[] = $definition->key;
        }

        return $keys;
    }
}
