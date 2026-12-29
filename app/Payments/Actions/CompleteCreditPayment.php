<?php

namespace App\Payments\Actions;

use App\Economy\Actions\AdjustWalletBalance;
use App\Economy\WalletCurrency;
use App\Economy\WalletTransactionType;
use App\Models\CreditPayment;
use App\Payments\CreditPaymentAdminEvent;
use App\Payments\CreditPaymentStatus;
use App\Payments\NotifyAdministratorsOfCreditPayment;
use App\Payments\SendCreditPaymentConfirmation;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Reconciles a verified provider result and credits the wallet exactly once.
 *
 * The first credit also queues the buyer's confirmation e-mail and the
 * administrators' notification, after the transaction commits; the first
 * refund notifies the administrators too.
 */
final readonly class CompleteCreditPayment
{
    /** Receives the shared audited wallet adjustment boundary. */
    public function __construct(private AdjustWalletBalance $adjustWalletBalance) {}

    /**
     * Credits verified payment terms once, attributing manual review when supplied.
     *
     * @param  array<string, mixed>  $confirmation
     */
    public function execute(CreditPayment $payment, array $confirmation, ?int $administratorId = null): CreditPayment
    {
        return DB::transaction(function () use ($payment, $confirmation, $administratorId): CreditPayment {
            $locked = CreditPayment::query()->lockForUpdate()->findOrFail($payment->getKey());

            if (($confirmation['refunded'] ?? false) === true) {
                if ($locked->status !== CreditPaymentStatus::Refunded) {
                    NotifyAdministratorsOfCreditPayment::dispatch((int) $locked->getKey(), CreditPaymentAdminEvent::Refunded)->afterCommit();
                }

                $locked->update(['status' => CreditPaymentStatus::Refunded, 'refunded_at' => now(), 'provider_payload' => $confirmation['payload'] ?? null]);

                return $locked->refresh();
            }
            if ($locked->credited_at !== null) {
                return $locked;
            }
            if (($confirmation['paid'] ?? false) !== true
                || (int) ($confirmation['amount_minor'] ?? -1) !== $locked->amount_minor
                || strtoupper((string) ($confirmation['currency'] ?? '')) !== $locked->currency) {
                throw new RuntimeException('Provider confirmation does not match the payment snapshot.');
            }
            $transaction = $this->adjustWalletBalance->execute(
                accountId: $locked->account_id,
                currency: WalletCurrency::Credits,
                type: WalletTransactionType::Payment,
                amount: $locked->credits,
                reason: 'Credits package payment · '.$locked->provider->value,
                administratorId: $administratorId,
                idempotencyKey: $locked->idempotency_key,
            );
            $locked->update([
                'status' => CreditPaymentStatus::Paid,
                'provider_transaction_id' => $confirmation['provider_transaction_id'] ?: null,
                'provider_payload' => $confirmation['payload'] ?? null,
                'wallet_transaction_id' => $transaction->getKey(),
                'paid_at' => now(),
                'credited_at' => now(),
            ]);
            SendCreditPaymentConfirmation::dispatch((int) $locked->getKey())->afterCommit();
            NotifyAdministratorsOfCreditPayment::dispatch((int) $locked->getKey(), CreditPaymentAdminEvent::Paid)->afterCommit();

            return $locked->refresh();
        }, attempts: 3);
    }
}
