<?php

namespace App\Http\Controllers\Account;

use App\Auth\GameAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\PurchaseCreditPackageRequest;
use App\Models\CreditPackage;
use App\Models\NewsPost;
use App\Payments\Actions\CreateCreditCheckout;
use App\Payments\Data\CreditPurchaseConsent;
use App\Payments\PaymentProvider;
use App\Website\TermsOfSalePage;
use Illuminate\Http\RedirectResponse;

/** Starts a hosted checkout for one authenticated account. */
final class CreditPurchaseController extends Controller
{
    /**
     * Records the buyer's consent with the payment and sends the buyer to the provider.
     */
    public function __invoke(
        PurchaseCreditPackageRequest $request,
        CreditPackage $creditPackage,
        CreateCreditCheckout $checkout,
        TermsOfSalePage $termsOfSalePage,
    ): RedirectResponse {
        $account = $request->user();
        abort_unless($account instanceof GameAccount, 403);
        $termsPage = $termsOfSalePage->current();
        abort_unless($termsPage instanceof NewsPost, 409);
        $consent = CreditPurchaseConsent::given(
            locale: app()->getLocale(),
            ipAddress: $request->ip(),
            termsPageId: (int) $termsPage->getKey(),
        );
        $payment = $checkout->execute(
            $account,
            $creditPackage,
            PaymentProvider::from($request->string('provider')->toString()),
            $consent,
        );

        return redirect()->away((string) $payment->provider_payload['checkout_url']);
    }
}
