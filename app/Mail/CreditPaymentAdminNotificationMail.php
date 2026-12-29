<?php

namespace App\Mail;

use App\Models\CreditPayment;
use App\Payments\CreditPaymentAdminEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells administrators that a credits order was paid, awaits a manual transfer, or was refunded.
 */
final class CreditPaymentAdminNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Creates the message for one order event.
     */
    public function __construct(
        private readonly CreditPayment $payment,
        private readonly CreditPaymentAdminEvent $event,
        private readonly MailBranding $mailBranding,
    ) {}

    /**
     * Puts the event, account and price in the subject so the inbox alone tells the story.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                address: (string) config('mail.from.address'),
                name: $this->mailBranding->senderName,
            ),
            subject: __('ui.credit_admin_mail.subjects.'.$this->event->value, [
                'account' => $this->payment->account_id,
                'price' => $this->price(),
            ]),
        );
    }

    /**
     * Provides the order details and a link to the order in the admin panel.
     */
    public function content(): Content
    {
        $snapshot = $this->payment->package_snapshot ?? [];
        $createdAt = $this->payment->created_at
            ?->copy()
            ->setTimezone((string) config('game.content_timezone'));

        return new Content(
            markdown: 'mail.credit-payment-admin-notification',
            with: [
                'event' => $this->event,
                'account' => $this->payment->account_id,
                'packageTitle' => (string) ($snapshot['title_en'] ?? ''),
                'credits' => number_format($this->payment->credits),
                'price' => $this->price(),
                'provider' => $this->payment->provider->label(),
                'status' => __('ui.admin.credit_payment_statuses.'.$this->payment->status->value),
                'createdAt' => $createdAt?->format('Y-m-d H:i T') ?? '',
                'paymentId' => $this->payment->public_id,
                'adminUrl' => route('admin.credit-payments.index', ['search' => $this->payment->public_id]),
                'mailBranding' => $this->mailBranding,
            ],
        );
    }

    /**
     * Confirms the notification never contains attachments.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }

    /**
     * Formats the order price with its currency.
     */
    private function price(): string
    {
        return number_format($this->payment->amount_minor / 100, 2).' '.$this->payment->currency;
    }
}
