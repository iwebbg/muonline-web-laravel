<?php

namespace Tests\Feature;

use App\Admin\Authorization\AdministratorPermission;
use App\Game\Contracts\GameAccountLookupRepository;
use App\Models\Administrator;
use App\Models\CreditPayment;
use App\Models\WalletTransaction;
use App\Payments\CreditPaymentStatus;
use App\Payments\PaymentProvider;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Verifies that economy administrators can approve or cancel stuck Credits orders by hand.
 */
final class AdminCreditPaymentReviewTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * Stops any provider request from leaving the test.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
    }

    /**
     * Credits a verified order once, from any unpaid status, and attributes it to the administrator.
     */
    #[TestWith([CreditPaymentStatus::Pending])]
    #[TestWith([CreditPaymentStatus::Cancelled])]
    #[TestWith([CreditPaymentStatus::Failed])]
    public function test_approval_credits_the_order_once_and_records_the_administrator(CreditPaymentStatus $status): void
    {
        $this->mock(GameAccountLookupRepository::class)->shouldReceive('exists')->once()->with('buyer01')->andReturnTrue();
        $payment = $this->payment(['status' => $status]);
        $administrator = Administrator::factory()->create();
        $url = route('admin.credit-payments.approve', $payment);
        $data = ['reference' => 'pi_3AbC.123', 'verified' => 1];

        $this->actingAs($administrator, 'admin')->post($url, $data)
            ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->actingAs($administrator, 'admin')->post($url, $data)
            ->assertRedirect()->assertSessionHasNoErrors();

        $payment->refresh();
        self::assertSame(CreditPaymentStatus::Paid, $payment->status);
        self::assertNotNull($payment->credited_at);
        self::assertSame('pi_3AbC.123', $payment->provider_transaction_id);
        self::assertSame($administrator->getKey(), $payment->provider_payload['manual_approval']['administrator_id']);
        self::assertSame($status->value, $payment->provider_payload['manual_approval']['previous_status']);
        $this->assertDatabaseHas('account_wallets', ['account_id' => 'buyer01', 'balance' => 500]);
        self::assertSame($administrator->getKey(), WalletTransaction::query()->sole()->performed_by_administrator_id);
    }

    /**
     * Refuses a transaction ID that already settled another order of the same provider.
     */
    public function test_approval_rejects_a_reference_that_settled_another_order(): void
    {
        $this->payment([
            'status' => CreditPaymentStatus::Paid,
            'provider_transaction_id' => 'pi_shared',
            'credited_at' => now(),
        ]);
        $payment = $this->payment();

        $this->actingAs(Administrator::factory()->create(), 'admin')
            ->post(route('admin.credit-payments.approve', $payment), ['reference' => 'pi_shared', 'verified' => 1])
            ->assertSessionHasErrors('reference');

        self::assertSame(CreditPaymentStatus::Pending, $payment->refresh()->status);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    /**
     * Requires the economy permission, the verification check and a non-Revolut Tag order.
     */
    public function test_approval_requires_permission_verification_and_a_provider_order(): void
    {
        $payment = $this->payment();
        $url = route('admin.credit-payments.approve', $payment);

        $this->actingAs(Administrator::factory()->gameMaster([AdministratorPermission::ManageContent])->create(), 'admin')
            ->post($url, ['reference' => 'pi_1', 'verified' => 1])
            ->assertForbidden();
        $this->actingAs(Administrator::factory()->create(), 'admin')
            ->post($url, ['reference' => 'pi 1'])
            ->assertSessionHasErrors(['reference', 'verified']);

        $payment->update(['provider' => PaymentProvider::RevolutTag]);
        $this->actingAs(Administrator::factory()->create(), 'admin')
            ->post($url, ['reference' => 'pi_1', 'verified' => 1])
            ->assertNotFound();

        $payment->update(['provider' => PaymentProvider::Stripe, 'status' => CreditPaymentStatus::Refunded]);
        $this->actingAs(Administrator::factory()->create(), 'admin')
            ->post($url, ['reference' => 'pi_1', 'verified' => 1])
            ->assertStatus(409);

        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    /**
     * Cancels a pending order, records the administrator and closes the provider checkout.
     */
    public function test_cancellation_closes_a_pending_order(): void
    {
        $payment = $this->payment(['provider_order_id' => 'cs_test_1']);
        $administrator = Administrator::factory()->create();

        $this->actingAs($administrator, 'admin')
            ->post(route('admin.credit-payments.cancel', $payment))
            ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('status');

        $payment->refresh();
        self::assertSame(CreditPaymentStatus::Cancelled, $payment->status);
        self::assertNotNull($payment->cancelled_at);
        self::assertSame($administrator->getKey(), $payment->provider_payload['cancelled_by_administrator_id']);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    /**
     * Leaves a paid order untouched and refuses administrators without the economy permission.
     */
    public function test_cancellation_refuses_paid_orders_and_other_administrators(): void
    {
        $paid = $this->payment(['status' => CreditPaymentStatus::Paid, 'credited_at' => now()]);
        $pending = $this->payment();

        $this->actingAs(Administrator::factory()->create(), 'admin')
            ->post(route('admin.credit-payments.cancel', $paid))
            ->assertSessionHasErrors('payment');
        $this->actingAs(Administrator::factory()->gameMaster([AdministratorPermission::ManageContent])->create(), 'admin')
            ->post(route('admin.credit-payments.cancel', $pending))
            ->assertForbidden();

        self::assertSame(CreditPaymentStatus::Paid, $paid->refresh()->status);
        self::assertSame(CreditPaymentStatus::Pending, $pending->refresh()->status);
    }

    /**
     * Shows the approve and cancel actions only on orders they can settle.
     */
    public function test_history_shows_review_actions_only_for_unsettled_orders(): void
    {
        $pending = $this->payment();
        $paid = $this->payment(['status' => CreditPaymentStatus::Paid, 'credited_at' => now()]);
        $cancelled = $this->payment(['status' => CreditPaymentStatus::Cancelled]);

        $this->actingAs(Administrator::factory()->create(), 'admin')
            ->get(route('admin.credit-payments.index'))
            ->assertOk()
            ->assertSee(route('admin.credit-payments.approve', $pending), false)
            ->assertSee(route('admin.credit-payments.cancel', $pending), false)
            ->assertSee(route('admin.credit-payments.approve', $cancelled), false)
            ->assertDontSee(route('admin.credit-payments.cancel', $cancelled), false)
            ->assertDontSee(route('admin.credit-payments.approve', $paid), false)
            ->assertDontSee(route('admin.credit-payments.cancel', $paid), false);
    }

    /**
     * Creates a Stripe order for the test buyer.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function payment(array $attributes = []): CreditPayment
    {
        return CreditPayment::factory()->create([
            'account_id' => 'buyer01',
            'provider' => PaymentProvider::Stripe,
            ...$attributes,
        ]);
    }
}
