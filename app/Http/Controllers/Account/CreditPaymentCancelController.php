<?php

namespace App\Http\Controllers\Account;

use App\Auth\GameAccount;
use App\Http\Controllers\Controller;
use App\Models\CreditPayment;
use App\Payments\Actions\CancelCreditPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Handles "Cancel and return" from a provider checkout and the cancel link on the transfer page.
 */
final class CreditPaymentCancelController extends Controller
{
    /**
     * Cancels the buyer's own unpaid order and returns to the Credits page.
     */
    public function __invoke(Request $request, CreditPayment $creditPayment, CancelCreditPayment $cancelCreditPayment): RedirectResponse
    {
        $account = $request->user();

        abort_unless($account instanceof GameAccount && hash_equals($creditPayment->account_id, $account->username), 404);

        if ($creditPayment->credited_at !== null) {
            return redirect()->route('account.credits.index')->with('status', __('ui.account.credits_payment_completed'));
        }

        $cancelCreditPayment->execute($creditPayment);

        return redirect()->route('account.credits.index')->with('status', __('ui.account.credits_payment_cancelled'));
    }
}
