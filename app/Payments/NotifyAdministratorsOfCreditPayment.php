<?php

namespace App\Payments;

use App\Admin\Authorization\AdministratorPermission;
use App\Mail\CreditPaymentAdminNotificationMail;
use App\Mail\MailBranding;
use App\Models\Administrator;
use App\Models\CreditPayment;
use App\Website\WebsiteSettingsManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * E-mails every active administrator who manages the economy about one credits order event.
 *
 * One message goes to the first address with the others in Bcc, so a retry
 * never leaves some administrators with a duplicate. A failed send is logged
 * and retried, and never thrown back into the payment request.
 */
final class NotifyAdministratorsOfCreditPayment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 600];

    /**
     * Creates the job for one payment and event.
     */
    public function __construct(
        public readonly int $creditPaymentId,
        public readonly CreditPaymentAdminEvent $event,
    ) {}

    /**
     * Finds the recipients and sends the notification.
     */
    public function handle(WebsiteSettingsManager $websiteSettingsManager): void
    {
        $payment = CreditPayment::query()->find($this->creditPaymentId);

        if ($payment === null) {
            return;
        }

        $recipients = $this->recipientAddresses();

        if ($recipients === []) {
            return;
        }

        try {
            Mail::to($recipients[0])
                ->bcc(array_slice($recipients, 1))
                ->send(new CreditPaymentAdminNotificationMail(
                    payment: $payment,
                    event: $this->event,
                    mailBranding: MailBranding::fromWebsiteSettings($websiteSettingsManager->current()),
                ));
        } catch (Throwable $exception) {
            $this->recordFailure($exception);
        }
    }

    /**
     * Returns the distinct e-mail addresses of active administrators who manage the economy.
     *
     * @return list<string>
     */
    private function recipientAddresses(): array
    {
        return Administrator::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->filter(static fn (Administrator $administrator): bool => $administrator->hasPermission(AdministratorPermission::ManageEconomy))
            ->map(static fn (Administrator $administrator): string => strtolower(trim((string) $administrator->email)))
            ->filter(static fn (string $email): bool => $email !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Logs the failure and retries later while attempts are left.
     */
    private function recordFailure(Throwable $exception): void
    {
        $willRetry = $this->job !== null && $this->attempts() < $this->tries;

        Log::error('The administrator credits order e-mail could not be sent.', [
            'credit_payment_id' => $this->creditPaymentId,
            'event' => $this->event->value,
            'attempt' => $this->attempts(),
            'will_retry' => $willRetry,
            'exception' => $exception->getMessage(),
        ]);

        if ($willRetry) {
            $this->release($this->backoff[$this->attempts() - 1] ?? 600);
        }
    }
}
