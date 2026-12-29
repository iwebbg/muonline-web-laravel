<?php

namespace App\Http\Controllers\Admin;

use App\Economy\Exceptions\WalletAdjustmentRejected;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveCreditPaymentRequest;
use App\Http\Requests\Admin\CancelCreditPaymentRequest;
use App\Models\Administrator;
use App\Models\CreditPayment;
use App\Payments\Actions\ApproveCreditPaymentManually;
use App\Payments\Actions\CancelCreditPayment;
use Illuminate\Http\RedirectResponse;

/**
 * Lets an economy administrator settle a stuck Credits order by hand.
 */
final class CreditPaymentReviewController extends Controller
{
    /**
     * Credits an order whose payment the administrator verified with the provider.
     */
    public function approve(
        ApproveCreditPaymentRequest $request,
        CreditPayment $creditPayment,
        ApproveCreditPaymentManually $approval,
    ): RedirectResponse {
        $administrator = $request->user('admin');

        abort_unless($administrator instanceof Administrator, 403);

        try {
            $approval->execute($creditPayment, $administrator, $request->string('reference')->toString());
        } catch (WalletAdjustmentRejected $exception) {
            return back()->withErrors([
                'payment' => __('ui.admin.wallet_errors.'.$exception->reason->value),
            ]);
        }

        return back()->with('status', __('ui.admin.credit_payment_approved', ['account' => $creditPayment->account_id]));
    }

    /**
     * Cancels a pending order that will not be paid.
     */
    public function cancel(
        CancelCreditPaymentRequest $request,
        CreditPayment $creditPayment,
        CancelCreditPayment $cancellation,
    ): RedirectResponse {
        $administrator = $request->user('admin');

        abort_unless($administrator instanceof Administrator, 403);

        if (! $cancellation->execute($creditPayment, $administrator)) {
            return back()->withErrors(['payment' => __('ui.admin.credit_payment_not_cancellable')]);
        }

        return back()->with('status', __('ui.admin.credit_payment_cancelled', ['account' => $creditPayment->account_id]));
    }
}
