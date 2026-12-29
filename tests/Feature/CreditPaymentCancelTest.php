<?php

namespace Tests\Feature;

use App\Admin\Authorization\AdministratorPermission;
use App\Auth\GameAccount;
use App\Mail\CreditPaymentAdminNotificationMail;
use App\Models\Administrator;
use App\Models\CreditPackage;
use App\Models\CreditPayment;
use App\Payments\Actions\CompleteCreditPayment;
use App\Payments\CreditPaymentAdminEvent;
use App\Payments\CreditPaymentStatus;
use App\Payments\Gateways\StripeGateway;
use App\Payments\NotifyAdministratorsOfCreditPayment;
use App\Payments\PaymentProvider;
use App\Website\WebsiteSettingsManager;
use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\Support\InteractsWithTermsOfSale;
use Tests\TestCase;

/**
 * Verifies that "Cancel and return" cancels the order, and that administrators are e-mailed about orders.
 */
final class CreditPaymentCancelTest extends TestCase
{
    use InteractsWithTermsOfSale;
    use LazilyRefreshDatabase;

    /**
     * Provides a game account table with one buyer who has an e-mail address.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.game', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);
        $database = $this->app->make(DatabaseManager::class);
        $database->purge('game');
        $connection = $database->connection('game');
        $connection->statement('CREATE TABLE MEMB_INFO (memb_guid INTEGER PRIMARY KEY, memb___id TEXT, memb__pwd TEXT, memb_name TEXT, mail_addr TEXT NULL, bloc_code TEXT, IsVip INTEGER DEFAULT 0)');
        $connection->table('MEMB_INFO')->insert([
            'memb_guid' => 1,
            'memb___id' => 'buyer01',
            'memb__pwd' => 'secret1',
            'memb_name' => 'Buyer',
            'mail_addr' => 'buyer@example.com',
            'bloc_code' => '0',
        ]);
    }

    /**
     * Confirms Stripe and PayPal send the buyer back to the cancel route of the order itself.
     */
    public function test_provider_checkouts_return_to_the_cancel_route_of_the_order(): void
    {
        config()->set('services.payments.stripe', ['enabled' => true, 'secret' => 'sk_test', 'webhook_secret' => 'whsec_test', 'base_url' => 'https://api.stripe.test']);
        $payment = CreditPayment::factory()->create(['account_id' => 'buyer01']);
        Http::preventStrayRequests();
        Http::fake(['https://api.stripe.test/v1/checkout/sessions' => Http::response(['id' => 'cs_test_1', 'url' => 'https://checkout.stripe.test/session'])]);

        $this->app->make(StripeGateway::class)->createCheckout($payment);

        Http::assertSent(fn (Request $request): bool => $request['cancel_url'] === route('account.credit-payments.cancel', $payment));
    }

    /**
     * Confirms cancelling a pending Stripe order marks it cancelled and expires the Checkout Session.
     */
    public function test_cancel_and_return_cancels_the_pending_order(): void
    {
        config()->set('services.payments.stripe', ['enabled' => true, 'secret' => 'sk_test', 'webhook_secret' => 'whsec_test', 'base_url' => 'https://api.stripe.test']);
        $payment = CreditPayment::factory()->create(['account_id' => 'buyer01', 'provider_order_id' => 'cs_test_1']);
        Http::preventStrayRequests();
        Http::fake(['https://api.stripe.test/v1/checkout/sessions/cs_test_1/expire' => Http::response(['id' => 'cs_test_1', 'status' => 'expired'])]);

        $this->actingAs($this->account('buyer01'))
            ->get(route('account.credit-payments.cancel', $payment))
            ->assertRedirect(route('account.credits.index'))
            ->assertSessionHas('status', __('ui.account.credits_payment_cancelled'));

        $payment->refresh();
        $this->assertSame(CreditPaymentStatus::Cancelled, $payment->status);
        $this->assertNotNull($payment->cancelled_at);
        Http::assertSentCount(1);
    }

    /**
     * Confirms a Revolut order is cancelled at Revolut too, and a provider error does not block the cancel.
     */
    public function test_revolut_order_is_cancelled_and_provider_errors_are_only_logged(): void
    {
        config()->set('services.payments.revolut', ['enabled' => true, 'secret' => 'secret', 'webhook_secret' => 'webhook', 'api_version' => '2026-08-17', 'base_url' => 'https://api.revolut.test']);
        $payment = CreditPayment::factory()->create(['account_id' => 'buyer01', 'provider' => PaymentProvider::Revolut, 'provider_order_id' => 'order-2']);
        Http::preventStrayRequests();
        Http::fake(['https://api.revolut.test/api/orders/order-2/cancel' => Http::response(['code' => 'error'], 500)]);

        $this->actingAs($this->account('buyer01'))
            ->get(route('account.credit-payments.cancel', $payment))
            ->assertRedirect(route('account.credits.index'));

        $this->assertSame(CreditPaymentStatus::Cancelled, $payment->refresh()->status);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.revolut.test/api/orders/order-2/cancel');
    }

    /**
     * Confirms a Revolut return for a cancelled order marks it cancelled instead of pending.
     */
    public function test_revolut_return_of_a_cancelled_order_cancels_it(): void
    {
        config()->set('services.payments.revolut', ['enabled' => true, 'secret' => 'secret', 'webhook_secret' => 'webhook', 'api_version' => '2026-08-17', 'base_url' => 'https://api.revolut.test']);
        $payment = CreditPayment::factory()->create(['account_id' => 'buyer01', 'provider' => PaymentProvider::Revolut, 'provider_order_id' => 'order-2']);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.revolut.test/api/orders/order-2' => Http::response(['id' => 'order-2', 'state' => 'cancelled', 'amount' => 500, 'currency' => 'EUR', 'merchant_order_ext_ref' => $payment->public_id]),
            'https://api.revolut.test/api/orders/order-2/cancel' => Http::response([], 422),
        ]);

        $this->actingAs($this->account('buyer01'))
            ->get(route('account.credit-payments.return', [$payment, 'provider' => 'revolut']))
            ->assertSessionHas('status', __('ui.account.credits_payment_cancelled'));

        $this->assertSame(CreditPaymentStatus::Cancelled, $payment->refresh()->status);
    }

    /**
     * Confirms paid orders and orders of other accounts are never cancelled.
     */
    public function test_paid_and_foreign_orders_are_not_cancelled(): void
    {
        Http::preventStrayRequests();
        $paid = CreditPayment::factory()->create(['account_id' => 'buyer01', 'status' => CreditPaymentStatus::Paid, 'credited_at' => now()]);
        $foreign = CreditPayment::factory()->create(['account_id' => 'someone']);

        $this->actingAs($this->account('buyer01'))
            ->get(route('account.credit-payments.cancel', $paid))
            ->assertSessionHas('status', __('ui.account.credits_payment_completed'));
        $this->get(route('account.credit-payments.cancel', $foreign))->assertNotFound();

        $this->assertSame(CreditPaymentStatus::Paid, $paid->refresh()->status);
        $this->assertSame(CreditPaymentStatus::Pending, $foreign->refresh()->status);
    }

    /**
     * Confirms a provider payment that arrives after a cancel still credits the order.
     */
    public function test_payment_confirmed_after_cancel_still_credits(): void
    {
        Mail::fake();
        $payment = CreditPayment::factory()->create(['account_id' => 'buyer01', 'status' => CreditPaymentStatus::Cancelled, 'cancelled_at' => now()]);

        $this->app->make(CompleteCreditPayment::class)->execute($payment, [
            'paid' => true, 'amount_minor' => 500, 'currency' => 'EUR', 'provider_transaction_id' => 'pi_1', 'payload' => [],
        ]);

        $payment->refresh();
        $this->assertSame(CreditPaymentStatus::Paid, $payment->status);
        $this->assertNotNull($payment->credited_at);
    }

    /**
     * Confirms a paid order e-mails active economy administrators once, in one message.
     */
    public function test_paid_order_notifies_economy_administrators(): void
    {
        Mail::fake();
        Administrator::factory()->create(['email' => 'owner@example.com']);
        Administrator::factory()->gameMaster([AdministratorPermission::ManageEconomy])->create(['email' => 'economy@example.com']);
        Administrator::factory()->gameMaster([AdministratorPermission::ManageContent])->create(['email' => 'content@example.com']);
        Administrator::factory()->create(['email' => 'inactive@example.com', 'is_active' => false]);
        $payment = CreditPayment::factory()->create(['account_id' => 'buyer01']);
        $complete = $this->app->make(CompleteCreditPayment::class);
        $confirmation = ['paid' => true, 'amount_minor' => 500, 'currency' => 'EUR', 'provider_transaction_id' => 'pi_1', 'payload' => []];

        $complete->execute($payment, $confirmation);
        $complete->execute($payment, $confirmation);

        Mail::assertSent(CreditPaymentAdminNotificationMail::class, 1);
        Mail::assertSent(CreditPaymentAdminNotificationMail::class, fn (CreditPaymentAdminNotificationMail $mail): bool => $mail->hasTo('owner@example.com')
            && $mail->hasBcc('economy@example.com')
            && ! $mail->hasBcc('content@example.com')
            && ! $mail->hasBcc('inactive@example.com'));
        $rendered = Mail::sent(CreditPaymentAdminNotificationMail::class)->first()->render();
        $this->assertStringContainsString('buyer01', $rendered);
        $this->assertStringContainsString('5.00 EUR', $rendered);
        $this->assertStringContainsString($payment->public_id, $rendered);
    }

    /**
     * Confirms a first refund notifies administrators and a repeated refund does not.
     */
    public function test_refund_notifies_administrators_once(): void
    {
        Mail::fake();
        Administrator::factory()->create(['email' => 'owner@example.com']);
        $payment = CreditPayment::factory()->create(['account_id' => 'buyer01', 'status' => CreditPaymentStatus::Paid, 'credited_at' => now()]);
        $complete = $this->app->make(CompleteCreditPayment::class);

        $complete->execute($payment, ['refunded' => true, 'payload' => []]);
        $complete->execute($payment, ['refunded' => true, 'payload' => []]);

        Mail::assertSent(CreditPaymentAdminNotificationMail::class, 1);
        $this->assertStringContainsString(
            'Credits order refunded',
            Mail::sent(CreditPaymentAdminNotificationMail::class)->first()->envelope()->subject,
        );
    }

    /**
     * Confirms nothing is sent when no administrator can receive it, and a mail error is not thrown.
     */
    public function test_notification_without_recipients_or_with_a_mail_error_does_not_fail(): void
    {
        $payment = CreditPayment::factory()->create(['account_id' => 'buyer01']);
        Mail::fake();

        (new NotifyAdministratorsOfCreditPayment((int) $payment->getKey(), CreditPaymentAdminEvent::Paid))->handle($this->app->make(WebsiteSettingsManager::class));
        Mail::assertNothingSent();

        Administrator::factory()->create(['email' => 'owner@example.com']);
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP is down'));

        (new NotifyAdministratorsOfCreditPayment((int) $payment->getKey(), CreditPaymentAdminEvent::Paid))->handle($this->app->make(WebsiteSettingsManager::class));
    }

    /**
     * Confirms a Revolut Tag order tells administrators a transfer is coming, and the buyer can cancel it.
     */
    public function test_revolut_tag_order_notifies_administrators_and_can_be_cancelled(): void
    {
        Mail::fake();
        Http::preventStrayRequests();
        config()->set('services.payments.revolut_tag', ['enabled' => true, 'tag' => '@server']);
        $this->publishTermsOfSale();
        Administrator::factory()->create(['email' => 'owner@example.com']);
        $package = CreditPackage::factory()->create(['credits' => 1200, 'price_minor' => 999, 'currency' => 'EUR']);
        $this->actingAs($this->account('buyer01'))->withSession(['_token' => 'payment-token']);

        $this->post(route('account.credit-packages.purchase', $package), [
            '_token' => 'payment-token', 'provider' => 'revolut_tag', 'immediate_delivery_consent' => '1',
        ]);
        $payment = CreditPayment::query()->sole();

        Mail::assertSent(CreditPaymentAdminNotificationMail::class, fn (CreditPaymentAdminNotificationMail $mail): bool => $mail->hasTo('owner@example.com')
            && str_contains($mail->envelope()->subject, 'awaits a Revolut Tag transfer: buyer01 · 9.99 EUR'));
        $this->get(route('account.revolut-tag.show', $payment))
            ->assertOk()
            ->assertSee(route('account.credit-payments.cancel', $payment), false);

        $this->get(route('account.credit-payments.cancel', $payment))->assertRedirect(route('account.credits.index'));

        $this->assertSame(CreditPaymentStatus::Cancelled, $payment->refresh()->status);
    }

    /**
     * Creates an authenticated game account.
     */
    private function account(string $username): GameAccount
    {
        return new GameAccount(1, $username, 'Buyer', 'buyer@example.com', false, false, 'secret1');
    }
}
