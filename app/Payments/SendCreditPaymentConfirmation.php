<?php

namespace App\Payments;

use App\Auth\GameAccount;
use App\Mail\CreditPaymentConfirmationMail;
use App\Mail\MailBranding;
use App\Models\CreditPayment;
use App\Website\TermsOfSalePage;
use App\Website\WebsiteSettingsManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends the confirmation e-mail of one credited payment in the background, exactly once.
 *
 * The payment row is the source of truth: the job claims it by setting
 * confirmation_email_sent_at before sending, so a repeated job never sends
 * twice. A failed send clears the claim, logs the error and is retried later.
 */
final class SendCreditPaymentConfirmation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 600];

    /**
     * Creates the job for one payment identifier.
     */
    public function __construct(
        public readonly int $creditPaymentId,
    ) {}

    /**
     * Claims the payment, finds the account's e-mail address and sends the confirmation.
     */
    public function handle(
        AuthFactory $auth,
        WebsiteSettingsManager $websiteSettingsManager,
        TermsOfSalePage $termsOfSalePage,
    ): void {
        $claimed = CreditPayment::query()
            ->whereKey($this->creditPaymentId)
            ->whereNotNull('credited_at')
            ->whereNull('confirmation_email_sent_at')
            ->update(['confirmation_email_sent_at' => now()]);

        if ($claimed === 0) {
            return;
        }

        $payment = CreditPayment::query()->findOrFail($this->creditPaymentId);

        try {
            $account = $auth->createUserProvider('users')?->retrieveById($payment->account_id);
            $email = $account instanceof GameAccount ? $account->email : null;

            if ($email === null || trim($email) === '') {
                Log::warning('The credit payment confirmation was not sent because the account has no e-mail address.', [
                    'credit_payment_id' => $payment->getKey(),
                    'payment_public_id' => $payment->public_id,
                ]);

                return;
            }

            Mail::to(trim($email))->send(new CreditPaymentConfirmationMail(
                payment: $payment,
                termsOfSaleUrl: $termsOfSalePage->url(),
                mailBranding: MailBranding::fromWebsiteSettings($websiteSettingsManager->current()),
            ));
        } catch (Throwable $exception) {
            $this->recordFailure($payment, $exception);
        }
    }

    /**
     * Clears the claim, logs the failure and retries later while attempts are left.
     *
     * The error is not thrown again: on the synchronous queue the job runs inside
     * the payment request, and a mail failure must never turn a credited
     * payment into an error response.
     */
    private function recordFailure(CreditPayment $payment, Throwable $exception): void
    {
        CreditPayment::query()
            ->whereKey($payment->getKey())
            ->update(['confirmation_email_sent_at' => null]);
        $willRetry = $this->job !== null && $this->attempts() < $this->tries;

        Log::error('The credit payment confirmation e-mail could not be sent.', [
            'credit_payment_id' => $payment->getKey(),
            'payment_public_id' => $payment->public_id,
            'attempt' => $this->attempts(),
            'will_retry' => $willRetry,
            'exception' => $exception->getMessage(),
        ]);

        if ($willRetry) {
            $this->release($this->backoff[$this->attempts() - 1] ?? 600);
        }
    }

    /**
     * Logs a confirmation that is given up on after every retry failed.
     */
    public function failed(Throwable $exception): void
    {
        Log::error('The credit payment confirmation e-mail was given up after every retry.', [
            'credit_payment_id' => $this->creditPaymentId,
            'exception' => $exception->getMessage(),
        ]);
    }
}
