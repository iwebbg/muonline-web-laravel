<?php

namespace App\Payments\Actions;

use App\Models\Administrator;
use App\Models\CreditPayment;
use App\Payments\CreditPaymentStatus;
use App\Payments\PaymentGatewayManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cancels an unpaid credits order when the buyer leaves the provider checkout
 * or an economy administrator closes a stale order.
 *
 * Only a pending, uncredited order changes. A provider that later confirms a
 * real payment still credits it, so a cancelled order never loses money.
 */
final readonly class CancelCreditPayment
{
    /**
     * Receives the provider gateways used to close the hosted checkout.
     */
    public function __construct(private PaymentGatewayManager $gateways) {}

    /**
     * Marks the order cancelled, then asks the provider to close its checkout.
     *
     * An administrator who cancels the order is recorded in its provider payload.
     *
     * @return bool Whether this call cancelled the order.
     */
    public function execute(CreditPayment $payment, ?Administrator $administrator = null): bool
    {
        $cancelled = DB::transaction(function () use ($payment, $administrator): bool {
            $locked = CreditPayment::query()->lockForUpdate()->findOrFail($payment->getKey());

            if ($locked->status !== CreditPaymentStatus::Pending || $locked->credited_at !== null) {
                return false;
            }

            $locked->update([
                'status' => CreditPaymentStatus::Cancelled,
                'cancelled_at' => now(),
                'provider_payload' => $administrator === null
                    ? $locked->provider_payload
                    : [
                        ...($locked->provider_payload ?? []),
                        'cancelled_by_administrator_id' => $administrator->getKey(),
                    ],
            ]);

            return true;
        });

        if ($cancelled) {
            $this->closeProviderCheckout($payment->refresh());
        }

        return $cancelled;
    }

    /**
     * Closes the hosted checkout so it cannot be paid later; a provider error is only logged.
     */
    private function closeProviderCheckout(CreditPayment $payment): void
    {
        try {
            $this->gateways->for($payment->provider)->cancelCheckout($payment);
        } catch (Throwable $exception) {
            Log::warning('The provider checkout of a cancelled credits order could not be closed.', [
                'credit_payment_id' => $payment->getKey(),
                'provider' => $payment->provider->value,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
