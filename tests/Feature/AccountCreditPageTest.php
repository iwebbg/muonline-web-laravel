<?php

namespace Tests\Feature;

use App\Auth\GameAccount;
use App\Models\AccountWallet;
use App\Models\CreditPackage;
use App\Models\CreditPayment;
use App\Models\WalletTransaction;
use App\Payments\PaymentProvider;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractsWithTermsOfSale;
use Tests\TestCase;

/**
 * Verifies the account-scoped Credits balance and paginated ledger page.
 */
final class AccountCreditPageTest extends TestCase
{
    use InteractsWithTermsOfSale;
    use LazilyRefreshDatabase;

    /**
     * Confirms guests cannot inspect an account Credits ledger.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('account.credits.index'));

        $response->assertRedirect(route('login'));
    }

    /**
     * Confirms the page exposes only the authenticated account's escaped ledger.
     */
    public function test_page_displays_owned_balance_and_transaction_history(): void
    {
        $wallet = AccountWallet::factory()->create([
            'account_id' => 'owner',
            'balance' => 125,
        ]);
        WalletTransaction::factory()->create([
            'account_wallet_id' => $wallet->getKey(),
            'account_id' => 'owner',
            'amount' => 125,
            'balance_before' => 0,
            'balance_after' => 125,
            'reason' => '<script>alert("private-wallet")</script>',
        ]);
        $otherWallet = AccountWallet::factory()->create([
            'account_id' => 'other',
            'balance' => 999,
        ]);
        WalletTransaction::factory()->create([
            'account_wallet_id' => $otherWallet->getKey(),
            'account_id' => 'other',
            'reason' => 'Other account private transaction',
        ]);

        $response = $this
            ->actingAs($this->account('owner'))
            ->get(route('account.credits.index'));

        $response
            ->assertOk()
            ->assertSee('Credits wallet')
            ->assertSee('125')
            ->assertDontSee('<script>alert("private-wallet")</script>', false)
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('Other account private transaction');
    }

    /**
     * Confirms the purchase form asks for the consent and links the selected Terms of Sale page.
     */
    public function test_purchase_form_requires_consent_linked_to_terms_of_sale(): void
    {
        config()->set('services.payments.revolut_tag', ['enabled' => true, 'tag' => '@server']);
        $this->publishTermsOfSale();
        CreditPackage::factory()->create();

        $response = $this
            ->actingAs($this->account('owner'))
            ->get(route('account.credits.index'));

        $response
            ->assertOk()
            ->assertSee('name="immediate_delivery_consent" value="1"', false)
            ->assertSee('I want the credits delivered immediately and I accept that once delivery starts I lose my 14-day right of withdrawal (')
            ->assertSee('<a href="'.route('pages.show', 'terms-of-sale').'"', false)
            ->assertDontSee('the Terms of Sale have not been published');
    }

    /**
     * Confirms the page explains that buying is off while no Terms of Sale page is selected.
     */
    public function test_purchase_form_is_hidden_without_terms_of_sale(): void
    {
        config()->set('services.payments.revolut_tag', ['enabled' => true, 'tag' => '@server']);
        CreditPackage::factory()->create();

        $response = $this
            ->actingAs($this->account('owner'))
            ->get(route('account.credits.index'));

        $response
            ->assertOk()
            ->assertSee('Credit purchases are not available yet because the Terms of Sale have not been published.')
            ->assertDontSee('name="immediate_delivery_consent"', false)
            ->assertDontSee('name="provider"', false);
    }

    /**
     * Confirms every enabled provider is a visible radio choice instead of a hidden dropdown.
     */
    public function test_purchase_form_shows_every_provider_as_a_visible_choice(): void
    {
        $this->enablePaypalAndRevolutTag();
        $this->publishTermsOfSale();
        CreditPackage::factory()->create();

        $response = $this
            ->actingAs($this->account('owner'))
            ->get(route('account.credits.index'));

        $response
            ->assertOk()
            ->assertSee('Pay with')
            ->assertSee('type="radio" name="provider" value="paypal" class="sr-only" checked required>', false)
            ->assertSee('type="radio" name="provider" value="revolut_tag" class="sr-only"  required>', false)
            ->assertSee('PayPal')
            ->assertSee('Revolut Tag')
            ->assertDontSee('<select name="provider"', false);
    }

    /**
     * Confirms a single provider needs no choice and is named on the Buy button.
     */
    public function test_purchase_form_with_one_provider_shows_no_choice(): void
    {
        config()->set('services.payments.revolut_tag', ['enabled' => true, 'tag' => '@server']);
        $this->publishTermsOfSale();
        CreditPackage::factory()->create();

        $response = $this
            ->actingAs($this->account('owner'))
            ->get(route('account.credits.index'));

        $response
            ->assertOk()
            ->assertSee('<input type="hidden" name="provider" value="revolut_tag">', false)
            ->assertSee('Buy with Revolut Tag')
            ->assertDontSee('Pay with')
            ->assertDontSee('type="radio" name="provider"', false)
            ->assertDontSee('<select name="provider"', false);
    }

    /**
     * Confirms the Bulgarian page labels the provider choice.
     */
    public function test_provider_choice_is_labelled_in_bulgarian(): void
    {
        $this->enablePaypalAndRevolutTag();
        $this->publishTermsOfSale();
        CreditPackage::factory()->create();

        $response = $this
            ->actingAs($this->account('owner'))
            ->withSession(['locale' => 'bg'])
            ->get(route('account.credits.index'));

        $response
            ->assertOk()
            ->assertSee('Плащане чрез');
    }

    /**
     * Confirms a purchase started from the choice still stores the chosen provider.
     *
     * @param  non-empty-string  $providerValue
     */
    #[DataProvider('choosableProviders')]
    public function test_purchase_with_each_visible_provider_posts_its_value(string $providerValue): void
    {
        $this->enablePaypalAndRevolutTag();
        $this->publishTermsOfSale();
        $package = CreditPackage::factory()->create();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paypal.test/v1/oauth2/token' => Http::response(['access_token' => 'access']),
            'https://api.paypal.test/v2/checkout/orders' => Http::response(['id' => 'order-1', 'links' => [['rel' => 'payer-action', 'href' => 'https://paypal.test/approve']]]),
        ]);
        $csrfToken = 'provider-choice-token';
        $this->actingAs($this->account('owner'))->withSession(['_token' => $csrfToken]);

        $this->get(route('account.credits.index'))
            ->assertSee('name="provider" value="'.$providerValue.'"', false);
        $response = $this->post(route('account.credit-packages.purchase', $package), [
            '_token' => $csrfToken,
            'provider' => $providerValue,
            'immediate_delivery_consent' => '1',
        ]);

        $response->assertRedirect();
        $this->assertSame(PaymentProvider::from($providerValue), CreditPayment::query()->sole()->provider);
    }

    /**
     * Lists the provider values offered by the two-provider purchase form.
     *
     * @return array<string, array{non-empty-string}>
     */
    public static function choosableProviders(): array
    {
        return [
            'PayPal' => ['paypal'],
            'Revolut Tag' => ['revolut_tag'],
        ];
    }

    /**
     * Enables PayPal and Revolut Tag with test credentials.
     */
    private function enablePaypalAndRevolutTag(): void
    {
        config()->set('services.payments.paypal', ['enabled' => true, 'client_id' => 'client', 'secret' => 'secret', 'webhook_id' => 'webhook', 'base_url' => 'https://api.paypal.test']);
        config()->set('services.payments.revolut_tag', ['enabled' => true, 'tag' => '@server']);
    }

    /**
     * Builds one authenticated legacy account identity.
     */
    private function account(string $username): GameAccount
    {
        return new GameAccount(
            guid: 1,
            username: $username,
            displayName: 'Credits Player',
            email: 'player@example.com',
            blocked: false,
            vip: false,
            password: 'secret1',
        );
    }
}
