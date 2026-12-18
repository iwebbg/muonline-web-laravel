<?php

namespace Tests\Feature;

use App\Admin\Authorization\AdministratorPermission;
use App\Game\Contracts\AccountEmailDirectory;
use App\Mail\MarketingCampaignMail;
use App\Marketing\MarketingAudienceMember;
use App\Marketing\MarketingCampaignMessages;
use App\Marketing\MarketingCampaignStatus;
use App\Marketing\MarketingRecipientStatus;
use App\Marketing\SendMarketingCampaignBatch;
use App\Models\Administrator;
use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignRecipient;
use App\Models\MarketingEmailSuppression;
use App\Models\WebsiteSetting;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use RuntimeException;
use Tests\TestCase;

/**
 * Verifies that administrators can write campaigns that reach every player once in the background.
 */
final class MarketingCampaignTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Sends batches of two without waiting, so several batches run in one test.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('marketing.batch_size', 2);
        config()->set('marketing.batch_delay_seconds', 0);
        config()->set('game.content_timezone', 'Europe/Sofia');
    }

    /**
     * Confirms only administrators who manage content reach the campaigns.
     */
    public function test_campaigns_require_the_content_permission(): void
    {
        $this->get(route('admin.marketing-campaigns.index'))->assertRedirect(route('admin.login'));

        $economyManager = Administrator::factory()->gameMaster([AdministratorPermission::ManageEconomy])->create();
        $this->actingAs($economyManager, 'admin')
            ->get(route('admin.marketing-campaigns.index'))
            ->assertForbidden();

        $contentManager = Administrator::factory()->gameMaster([AdministratorPermission::ManageContent])->create();
        $this->actingAs($contentManager, 'admin')
            ->get(route('admin.marketing-campaigns.index'))
            ->assertOk()
            ->assertSee('Email campaigns');
    }

    /**
     * Confirms a draft is saved, shown with its audience and can still change.
     */
    public function test_administrator_writes_and_edits_a_draft(): void
    {
        $this->useAudience([['hero1', 'hero1@example.com'], ['hero2', 'hero2@example.com']]);
        $this->actingAs(Administrator::factory()->create(), 'admin');

        $response = $this->post(route('admin.marketing-campaigns.store'), [
            'subject' => '  The server opens tonight ',
            'preheader' => '',
            'body_markdown' => 'Come at **20:00**.',
            'locale' => 'bg',
        ]);

        $campaign = MarketingCampaign::query()->sole();
        $response->assertRedirect(route('admin.marketing-campaigns.edit', $campaign));
        $this->assertSame('The server opens tonight', $campaign->subject);
        $this->assertNull($campaign->preheader);
        $this->assertSame(MarketingCampaignStatus::Draft, $campaign->status);

        $this->get(route('admin.marketing-campaigns.edit', $campaign))
            ->assertOk()
            ->assertSee('Recipients right now: 2.');

        $this->put(route('admin.marketing-campaigns.update', $campaign), [
            'subject' => 'Opening moved',
            'body_markdown' => 'Come at 21:00.',
            'locale' => 'en',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Opening moved', $campaign->refresh()->subject);
    }

    /**
     * Confirms the preview renders Markdown inside the branded layout and drops raw HTML.
     */
    public function test_preview_renders_safe_markdown(): void
    {
        $campaign = MarketingCampaign::factory()->create([
            'body_markdown' => "## Gates open\n\nJoin [here](https://play.example.com) <script>alert(1)</script> [bad](javascript:alert(1))",
        ]);

        $this->actingAs(Administrator::factory()->create(), 'admin')
            ->get(route('admin.marketing-campaigns.preview', $campaign))
            ->assertOk()
            ->assertSee('>Gates open</h2>', false)
            ->assertSee('href="https://play.example.com"', false)
            ->assertDontSee('<script>', false)
            ->assertDontSee('javascript:', false)
            ->assertSee('This is a test copy.');
    }

    /**
     * Confirms every valid, subscribed address gets exactly one email in background batches.
     */
    public function test_campaign_reaches_each_subscribed_address_once(): void
    {
        Mail::fake();
        $this->useAudience([
            ['hero1', 'Hero1@Example.com'],
            ['hero2', 'hero2@example.com'],
            ['twin', 'hero1@example.com'],
            ['broken', 'not-an-email'],
            ['quiet', 'quiet@example.com'],
            ['hero3', 'hero3@example.com'],
            ['hero4', 'hero4@example.com'],
        ]);
        MarketingEmailSuppression::query()->create(['email' => 'quiet@example.com', 'unsubscribed_at' => now()]);
        $administrator = Administrator::factory()->create();
        $campaign = MarketingCampaign::factory()->create(['locale' => 'bg']);

        $this->actingAs($administrator, 'admin')
            ->post(route('admin.marketing-campaigns.queue', $campaign), ['send_mode' => 'now'])
            ->assertSessionHas('status', 'The campaign is on its way to 4 addresses.');

        $campaign->refresh();
        $this->assertSame(MarketingCampaignStatus::Sent, $campaign->status);
        $this->assertSame(4, $campaign->recipients_total);
        $this->assertSame(4, $campaign->sent_count);
        $this->assertSame($administrator->getKey(), $campaign->queued_by_administrator_id);
        $this->assertNotNull($campaign->finished_at);
        Mail::assertSent(MarketingCampaignMail::class, 4);

        foreach (['hero1@example.com', 'hero2@example.com', 'hero3@example.com', 'hero4@example.com'] as $email) {
            Mail::assertSent(
                MarketingCampaignMail::class,
                fn (MarketingCampaignMail $mail): bool => $mail->hasTo($email) && $mail->locale === 'bg',
            );
        }

        Mail::assertNotSent(MarketingCampaignMail::class, fn (MarketingCampaignMail $mail): bool => $mail->hasTo('quiet@example.com'));

        $this->post(route('admin.marketing-campaigns.queue', $campaign), ['send_mode' => 'now'])
            ->assertSessionHasErrors('campaign');
        Mail::assertSent(MarketingCampaignMail::class, 4);
    }

    /**
     * Confirms each email carries the branded body and a working one-click unsubscribe header.
     */
    public function test_email_offers_a_personal_unsubscribe_link(): void
    {
        WebsiteSetting::query()->create(['brand_title' => 'LegendaryMU']);
        $campaign = MarketingCampaign::factory()->create();
        $recipient = $this->recipient($campaign, 'hero@example.com');
        $mail = $this->app->make(MarketingCampaignMessages::class)->forRecipient($campaign, $recipient);

        $html = $mail->render();
        $unsubscribeUrl = URL::signedRoute('marketing.unsubscribe', ['marketingCampaignRecipient' => $recipient->getKey()]);

        $this->assertStringContainsString('LegendaryMU', $html);
        $this->assertStringContainsString('>play</strong>', $html);
        $this->assertStringContainsString(e($unsubscribeUrl), $html);
        $this->assertSame('<'.$unsubscribeUrl.'>', $mail->headers()->text['List-Unsubscribe']);
        $this->assertSame('List-Unsubscribe=One-Click', $mail->headers()->text['List-Unsubscribe-Post']);
    }

    /**
     * Confirms the link asks first, the confirmation and mail programs unsubscribe, and forged links fail.
     */
    public function test_player_unsubscribes_through_the_signed_link(): void
    {
        $recipient = $this->recipient(MarketingCampaign::factory()->create(), 'Hero@Example.com');
        $unsubscribeUrl = URL::signedRoute('marketing.unsubscribe', ['marketingCampaignRecipient' => $recipient->getKey()]);

        $this->get($unsubscribeUrl)
            ->assertOk()
            ->assertSee('Unsubscribe me')
            ->assertSee('action="'.e($unsubscribeUrl).'"', false);
        $this->assertSame(0, MarketingEmailSuppression::query()->count());

        $this->get(route('marketing.unsubscribe', ['marketingCampaignRecipient' => $recipient->getKey()]))->assertForbidden();
        $this->post(route('marketing.unsubscribe.store', ['marketingCampaignRecipient' => $recipient->getKey()]))->assertForbidden();

        $this->post($unsubscribeUrl, ['List-Unsubscribe' => 'One-Click'])
            ->assertOk()
            ->assertSee('You are unsubscribed');
        $this->post($unsubscribeUrl)->assertOk();

        $this->assertSame('hero@example.com', MarketingEmailSuppression::query()->sole()->email);
    }

    /**
     * Confirms a mail server error is retried, then reported, and the failed addresses can be sent again.
     */
    public function test_failed_addresses_are_reported_and_retried(): void
    {
        $this->useAudience([['hero1', 'hero1@example.com']]);
        config()->set('mail.default', 'failing');
        config()->set('mail.mailers.failing', ['transport' => 'failing']);
        Mail::extend('failing', fn (): never => throw new RuntimeException('SMTP is down'));
        $campaign = MarketingCampaign::factory()->create();
        $this->actingAs(Administrator::factory()->create(), 'admin');

        $this->post(route('admin.marketing-campaigns.queue', $campaign), ['send_mode' => 'now']);

        $campaign->refresh();
        $recipient = $campaign->recipients()->sole();
        $this->assertSame(MarketingCampaignStatus::Partial, $campaign->status);
        $this->assertSame(1, $campaign->failed_count);
        $this->assertSame(MarketingRecipientStatus::Failed, $recipient->status);
        $this->assertSame(3, $recipient->attempts);
        $this->assertSame('SMTP is down', $recipient->last_error);
        $this->get(route('admin.marketing-campaigns.edit', $campaign))
            ->assertSee('SMTP is down')
            ->assertSee('Try again (1)');

        Mail::fake();
        $this->post(route('admin.marketing-campaigns.retry', $campaign))
            ->assertSessionHas('status', '1 addresses will be tried again.');

        $this->assertSame(MarketingCampaignStatus::Sent, $campaign->refresh()->status);
        $this->assertSame(1, $campaign->sent_count);
        $this->assertSame(0, $campaign->failed_count);
        Mail::assertSent(MarketingCampaignMail::class, 1);
    }

    /**
     * Confirms a queue worker sends one batch, then leaves the rest for a later job.
     */
    public function test_worker_sends_one_batch_and_pauses_before_the_next(): void
    {
        config()->set('marketing.batch_delay_seconds', 60);
        Mail::fake();
        Queue::fake();
        $this->useAudience([['hero1', 'hero1@example.com'], ['hero2', 'hero2@example.com'], ['hero3', 'hero3@example.com']]);
        $campaign = MarketingCampaign::factory()->create();
        $this->actingAs(Administrator::factory()->create(), 'admin')
            ->post(route('admin.marketing-campaigns.queue', $campaign), ['send_mode' => 'now']);
        Queue::assertPushed(SendMarketingCampaignBatch::class, 1);

        $this->travelTo(CarbonImmutable::parse('2026-12-18 10:00:00', 'UTC'));
        $job = (new SendMarketingCampaignBatch($campaign->getKey()))->withFakeQueueInteractions();
        $job->handle($this->app->make(MarketingCampaignMessages::class));

        Mail::assertSent(MarketingCampaignMail::class, 2);
        $campaign->refresh();
        $this->assertSame(MarketingCampaignStatus::Sending, $campaign->status);
        $this->assertSame(2, $campaign->sent_count);
        Queue::assertPushed(
            SendMarketingCampaignBatch::class,
            fn (SendMarketingCampaignBatch $nextJob): bool => $nextJob->delay instanceof DateTimeInterface
                && CarbonImmutable::instance($nextJob->delay)->equalTo(CarbonImmutable::parse('2026-12-18 10:01:00', 'UTC')),
        );
    }

    /**
     * Confirms a campaign set for the opening waits for it and can be stopped before it starts.
     */
    public function test_scheduled_campaign_waits_and_can_be_cancelled(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-18 10:00:00', 'UTC'));
        Queue::fake();
        $this->useAudience([['hero1', 'hero1@example.com']]);
        $campaign = MarketingCampaign::factory()->create();
        $this->actingAs(Administrator::factory()->create(), 'admin');

        $this->post(route('admin.marketing-campaigns.queue', $campaign), [
            'send_mode' => 'scheduled',
            'scheduled_at' => '2026-12-20T20:00',
        ])->assertSessionHasNoErrors();

        $campaign->refresh();
        $this->assertSame(MarketingCampaignStatus::Scheduled, $campaign->status);
        $this->assertSame('2026-12-20 18:00:00', $campaign->scheduled_at?->utc()->format('Y-m-d H:i:s'));
        Queue::assertPushed(
            SendMarketingCampaignBatch::class,
            fn (SendMarketingCampaignBatch $job): bool => $job->campaignId === $campaign->getKey()
                && $job->delay instanceof DateTimeInterface
                && CarbonImmutable::instance($job->delay)->equalTo($campaign->scheduled_at),
        );

        $this->post(route('admin.marketing-campaigns.cancel', $campaign))->assertSessionHasNoErrors();

        Mail::fake();
        (new SendMarketingCampaignBatch($campaign->getKey()))->handle(
            $this->app->make(MarketingCampaignMessages::class),
        );
        $this->assertSame(MarketingCampaignStatus::Cancelled, $campaign->refresh()->status);
        $this->assertSame(MarketingRecipientStatus::Cancelled, $campaign->recipients()->sole()->status);
        Mail::assertNothingSent();
    }

    /**
     * Confirms sending a stopped campaign again skips the players who already received it.
     */
    public function test_resending_a_cancelled_campaign_skips_delivered_addresses(): void
    {
        Mail::fake();
        $this->useAudience([['hero1', 'hero1@example.com'], ['hero2', 'hero2@example.com']]);
        $campaign = MarketingCampaign::factory()->create(['status' => MarketingCampaignStatus::Cancelled]);
        $this->recipient($campaign, 'hero1@example.com', MarketingRecipientStatus::Sent);
        $this->recipient($campaign, 'hero2@example.com', MarketingRecipientStatus::Cancelled);

        $this->actingAs(Administrator::factory()->create(), 'admin')
            ->post(route('admin.marketing-campaigns.queue', $campaign), ['send_mode' => 'now'])
            ->assertSessionHas('status', 'The campaign is on its way to 1 addresses.');

        $campaign->refresh();
        $this->assertSame(2, $campaign->recipients_total);
        $this->assertSame(2, $campaign->sent_count);
        Mail::assertSent(MarketingCampaignMail::class, 1);
        Mail::assertSent(MarketingCampaignMail::class, fn (MarketingCampaignMail $mail): bool => $mail->hasTo('hero2@example.com'));
    }

    /**
     * Confirms an empty audience is refused and only drafts can be deleted.
     */
    public function test_empty_audience_and_deleting_rules(): void
    {
        $this->useAudience([]);
        $draft = MarketingCampaign::factory()->create();
        $sentCampaign = MarketingCampaign::factory()->create(['status' => MarketingCampaignStatus::Sent]);
        $this->actingAs(Administrator::factory()->create(), 'admin');

        $this->post(route('admin.marketing-campaigns.queue', $draft), ['send_mode' => 'now'])
            ->assertSessionHasErrors(['campaign' => 'There are no new addresses to send to.']);
        $this->assertSame(MarketingCampaignStatus::Draft, $draft->refresh()->status);

        $this->delete(route('admin.marketing-campaigns.destroy', $sentCampaign))->assertSessionHasErrors('campaign');
        $this->delete(route('admin.marketing-campaigns.destroy', $draft))->assertRedirect(route('admin.marketing-campaigns.index'));
        $this->assertSame(1, MarketingCampaign::query()->count());
    }

    /**
     * Confirms the test email reaches only the typed address and has no unsubscribe link.
     */
    public function test_test_email_goes_only_to_the_administrator(): void
    {
        Mail::fake();
        $campaign = MarketingCampaign::factory()->create();

        $this->actingAs(Administrator::factory()->create(), 'admin')
            ->post(route('admin.marketing-campaigns.test', $campaign), ['test_email' => 'admin@example.com'])
            ->assertSessionHas('status', 'The test email was sent to admin@example.com.');

        Mail::assertSent(MarketingCampaignMail::class, 1);
        Mail::assertSent(
            MarketingCampaignMail::class,
            fn (MarketingCampaignMail $mail): bool => $mail->hasTo('admin@example.com')
                && ! isset($mail->headers()->text['List-Unsubscribe']),
        );
        $this->assertSame(MarketingCampaignStatus::Draft, $campaign->refresh()->status);
    }

    /**
     * Replaces the game account directory with the given accounts.
     *
     * @param  list<array{string, string}>  $accounts
     */
    private function useAudience(array $accounts): void
    {
        $members = [];

        foreach ($accounts as [$accountId, $email]) {
            $members[] = new MarketingAudienceMember($accountId, $email);
        }

        $this->app->instance(AccountEmailDirectory::class, new readonly class($members) implements AccountEmailDirectory
        {
            /**
             * Keeps the accounts the test provides.
             *
             * @param  list<MarketingAudienceMember>  $members
             */
            public function __construct(private array $members) {}

            /**
             * Passes the accounts in chunks like the real directory.
             */
            public function eachActiveAccount(int $chunkSize, callable $callback): void
            {
                foreach (array_chunk($this->members, $chunkSize) as $chunk) {
                    $callback($chunk);
                }
            }

            /**
             * Counts the provided accounts.
             */
            public function countActiveAccounts(): int
            {
                return count($this->members);
            }
        });
    }

    /**
     * Creates one recipient row of a campaign.
     */
    private function recipient(
        MarketingCampaign $campaign,
        string $email,
        MarketingRecipientStatus $status = MarketingRecipientStatus::Queued,
    ): MarketingCampaignRecipient {
        return MarketingCampaignRecipient::query()->create([
            'marketing_campaign_id' => $campaign->getKey(),
            'account_id' => 'hero',
            'email' => $email,
            'status' => $status,
        ]);
    }
}
