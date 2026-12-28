<?php

namespace Tests\Feature;

use App\Auth\GameAccount;
use App\Models\AccountWallet;
use App\Models\CreditPackage;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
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
