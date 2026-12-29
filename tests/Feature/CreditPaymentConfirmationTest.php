<?php

namespace Tests\Feature;

use App\Mail\CreditPaymentConfirmationMail;
use App\Models\Administrator;
use App\Models\CreditPayment;
use App\Payments\Actions\CompleteCreditPayment;
use App\Payments\Actions\ConfirmRevolutTagPayment;
use App\Payments\PaymentProvider;
use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\Support\InteractsWithTermsOfSale;
use Tests\TestCase;

/**
 * Verifies the bilingual confirmation e-mail that follows a credited payment, sent exactly once.
 */
final class CreditPaymentConfirmationTest extends TestCase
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
     * Confirms a credited payment sends one bilingual e-mail with the package, price, id and consent.
     */
    public function test_completed_payment_sends_one_bilingual_confirmation(): void
    {
        Mail::fake();
        $termsPage = $this->publishTermsOfSale();
        $payment = $this->pendingPayment(PaymentProvider::Stripe, consentLocale: 'bg');
        $confirmation = ['paid' => true, 'amount_minor' => 999, 'currency' => 'EUR', 'provider_transaction_id' => 'pi_1'];

        $this->app->make(CompleteCreditPayment::class)->execute($payment, $confirmation);
        $this->app->make(CompleteCreditPayment::class)->execute($payment, $confirmation);

        Mail::assertSentCount(1);
        Mail::assertSent(CreditPaymentConfirmationMail::class, fn (CreditPaymentConfirmationMail $mail): bool => $mail->hasTo('buyer@example.com'));
        $this->assertNotNull($payment->refresh()->confirmation_email_sent_at);

        $renderedMail = Mail::sent(CreditPaymentConfirmationMail::class)->first()->render();

        $this->assertStringContainsString('Your credits have been delivered', $renderedMail);
        $this->assertStringContainsString('Кредитите ти са доставени', $renderedMail);
        $this->assertStringContainsString('Starter Credits', $renderedMail);
        $this->assertStringContainsString('Стартови Credits', $renderedMail);
        $this->assertStringContainsString('1,200', $renderedMail);
        $this->assertStringContainsString('9.99 EUR', $renderedMail);
        $this->assertStringContainsString($payment->public_id, $renderedMail);
        $this->assertStringContainsString('Искам кредитите да бъдат доставени веднага и приемам, че щом доставката започне, губя правото си на отказ в 14-дневен срок (Условия за продажба).', $renderedMail);
        $this->assertStringContainsString(route('pages.show', $termsPage->slug), $renderedMail);
    }

    /**
     * Confirms the administrator's Revolut Tag credit sends the confirmation once as well.
     */
    public function test_revolut_tag_confirmation_sends_one_confirmation(): void
    {
        Mail::fake();
        $this->publishTermsOfSale();
        $payment = $this->pendingPayment(PaymentProvider::RevolutTag, consentLocale: 'en');
        $administrator = Administrator::factory()->create();
        $confirmRevolutTagPayment = $this->app->make(ConfirmRevolutTagPayment::class);

        $confirmRevolutTagPayment->execute($payment, $administrator, 'TRANSFER-1');
        $confirmRevolutTagPayment->execute($payment, $administrator, 'TRANSFER-1');

        Mail::assertSent(CreditPaymentConfirmationMail::class, 1);
        $renderedMail = Mail::sent(CreditPaymentConfirmationMail::class)->first()->render();
        $this->assertStringContainsString('I want the credits delivered immediately and I accept that once delivery starts I lose my 14-day right of withdrawal (Terms of Sale).', $renderedMail);
    }

    /**
     * Confirms a failed send is logged, keeps the payment credited and can be sent again later.
     */
    public function test_failed_send_is_logged_and_does_not_undo_the_credit(): void
    {
        Log::spy();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP is down'));
        $payment = $this->pendingPayment(PaymentProvider::Stripe, consentLocale: 'en');

        $credited = $this->app->make(CompleteCreditPayment::class)->execute($payment, [
            'paid' => true,
            'amount_minor' => 999,
            'currency' => 'EUR',
            'provider_transaction_id' => 'pi_2',
        ]);

        $this->assertNotNull($credited->credited_at);
        $this->assertNull($payment->refresh()->confirmation_email_sent_at);
        Log::shouldHaveReceived('error')
            ->withArgs(fn (string $message, array $context): bool => $message === 'The credit payment confirmation e-mail could not be sent.'
                && $context['credit_payment_id'] === $payment->getKey()
                && $context['exception'] === 'SMTP is down')
            ->once();
    }

    /**
     * Creates one pending payment whose buyer consented in the given locale.
     */
    private function pendingPayment(PaymentProvider $provider, string $consentLocale): CreditPayment
    {
        return CreditPayment::factory()->create([
            'account_id' => 'buyer01',
            'provider' => $provider,
            'credits' => 1200,
            'amount_minor' => 999,
            'currency' => 'EUR',
            'provider_payload' => ['recipient_tag' => '@server', 'reference' => 'buyer01'],
            'consented_at' => now(),
            'consent_locale' => $consentLocale,
            'consent_text_hash' => str_repeat('a', 64),
            'consent_ip' => '127.0.0.1',
        ]);
    }
}
