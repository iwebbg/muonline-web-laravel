<?php

namespace App\Payments\Actions;

use App\Models\Administrator;
use App\Models\CreditPayment;
use App\Payments\CreditPaymentStatus;
use App\Payments\PaymentProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Credits a provider order that an economy administrator verified outside the website.
 *
 * Used when a buyer paid but the provider never confirmed the order to the
 * website, for example after a missed webhook. Revolut Tag transfers keep their
 * own receipt flow in ConfirmRevolutTagPayment.
 */
final readonly class ApproveCreditPaymentManually
{
    /**
     * Statuses an unpaid order may still be approved from.
     */
    public const APPROVABLE_STATUSES = [
        CreditPaymentStatus::Pending,
        CreditPaymentStatus::Cancelled,
        CreditPaymentStatus::Failed,
    ];

    /**
     * Reuses the common verified-payment wallet boundary.
     */
    public function __construct(private CompleteCreditPayment $complete) {}

    /**
     * Locks the order and credits its snapshotted package once, attributed to the administrator.
     *
     * @throws ValidationException When the reference already settled another order of the same provider.
     */
    public function execute(CreditPayment $payment, Administrator $administrator, string $reference): CreditPayment
    {
        return DB::transaction(function () use ($payment, $administrator, $reference): CreditPayment {
            $locked = CreditPayment::query()->lockForUpdate()->findOrFail($payment->getKey());

            abort_if($locked->provider === PaymentProvider::RevolutTag, 404);

            if ($locked->credited_at !== null) {
                return $locked;
            }

            abort_unless(in_array($locked->status, self::APPROVABLE_STATUSES, true), 409);

            $referenceSettledAnotherOrder = CreditPayment::query()
                ->where('provider', $locked->provider)
                ->where('provider_transaction_id', $reference)
                ->whereKeyNot($locked->getKey())
                ->whereNotNull('credited_at')
                ->exists();

            if ($referenceSettledAnotherOrder) {
                throw ValidationException::withMessages([
                    'reference' => __('ui.admin.credit_payment_reference_used'),
                ]);
            }

            return $this->complete->execute($locked, [
                'paid' => true,
                'amount_minor' => $locked->amount_minor,
                'currency' => $locked->currency,
                'provider_transaction_id' => $reference,
                'payload' => [
                    ...($locked->provider_payload ?? []),
                    'manual_approval' => [
                        'administrator_id' => $administrator->getKey(),
                        'reference' => $reference,
                        'previous_status' => $locked->status->value,
                        'approved_at' => now()->toIso8601String(),
                    ],
                ],
            ], administratorId: (int) $administrator->getKey());
        }, attempts: 3);
    }
}
