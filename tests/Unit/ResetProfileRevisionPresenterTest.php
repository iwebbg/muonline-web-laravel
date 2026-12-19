<?php

namespace Tests\Unit;

use App\Models\ResetProfileRevision;
use App\Reset\ResetProfileRevisionPresenter;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

/**
 * Verifies reset-profile audit snapshots become readable revision changes.
 */
final class ResetProfileRevisionPresenterTest extends TestCase
{
    /**
     * Confirms a revision saved before the bonus and VIP fields existed shows no false change.
     */
    public function test_revision_without_the_new_fields_shows_only_its_own_change(): void
    {
        $this->app->setLocale('en');
        $revision = new ResetProfileRevision([
            'revision' => 1,
            'before_snapshot' => ['requiredLevel' => 350],
            'after_snapshot' => ['requiredLevel' => 300],
        ]);

        $presented = (new ResetProfileRevisionPresenter)->present(new Collection([$revision]));

        $this->assertSame(
            [['label' => 'Required level', 'before' => '350', 'after' => '300']],
            $presented[0]['changes'],
        );
    }

    /**
     * Confirms the bonus and a cleared VIP level are readable in the history.
     */
    public function test_presenter_describes_bonus_and_vip_changes(): void
    {
        $this->app->setLocale('en');
        $revision = new ResetProfileRevision([
            'revision' => 2,
            'before_snapshot' => ['vipRequiredLevel' => 300, 'resetPointsPerGrandReset' => 0],
            'after_snapshot' => ['vipRequiredLevel' => null, 'resetPointsPerGrandReset' => 10_000],
        ]);

        $presented = (new ResetProfileRevisionPresenter)->present(new Collection([$revision]));

        $this->assertSame([
            ['label' => 'Required level with VIP', 'before' => '300', 'after' => 'Not set'],
            ['label' => 'Bonus points per reset for each grand reset', 'before' => '0', 'after' => '10,000'],
        ], $presented[0]['changes']);
    }

    /**
     * Confirms unchanged fields are omitted and stored values receive readable labels.
     */
    public function test_presenter_describes_only_changed_settings(): void
    {
        $this->app->setLocale('en');
        $revision = new ResetProfileRevision([
            'revision' => 2,
            'before_snapshot' => [
                'enabled' => true,
                'requiredLevel' => 350,
                'maximumResets' => 999,
                'pointsMode' => 'fixed',
            ],
            'after_snapshot' => [
                'enabled' => false,
                'requiredLevel' => 450,
                'maximumResets' => 999,
                'pointsMode' => 'cumulative',
            ],
        ]);
        $revisions = new Collection([$revision]);

        $presented = (new ResetProfileRevisionPresenter)->present($revisions);

        $this->assertSame(2, $presented[0]['revision']);
        $this->assertSame([
            [
                'label' => 'Enabled',
                'before' => 'Enabled',
                'after' => 'Disabled',
            ],
            [
                'label' => 'Required level',
                'before' => '350',
                'after' => '450',
            ],
            [
                'label' => 'Points calculation',
                'before' => 'Fixed points each reset',
                'after' => 'Points × reset number',
            ],
        ], $presented[0]['changes']);
    }
}
