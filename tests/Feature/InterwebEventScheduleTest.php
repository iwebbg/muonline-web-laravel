<?php

namespace Tests\Feature;

use App\Game\Events\EventProfileReader;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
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
