<?php

namespace App\Mail;

use App\Models\CreditPayment;
use App\Payments\Data\CreditPurchaseConsent;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Confirms in English and Bulgarian that the credits of one payment were delivered.
 */
final class CreditPaymentConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Creates the message for one credited payment.
     */
    public function __construct(
        private readonly CreditPayment $payment,
        private readonly ?string $termsOfSaleUrl,
        private readonly MailBranding $mailBranding,
    ) {}

    /**
     * Defines the bilingual subject.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                address: (string) config('mail.from.address'),
                name: $this->mailBranding->senderName,
            ),
            subject: __('ui.credit_receipt.mail_subject', [], 'en').' / '.__('ui.credit_receipt.mail_subject', [], 'bg'),
        );
    }

    /**
     * Provides the package, credits, price, date, payment id and the accepted consent.
     */
    public function content(): Content
    {
        $snapshot = $this->payment->package_snapshot ?? [];
        $creditedAt = $this->payment->credited_at
            ?->copy()
            ->setTimezone((string) config('game.content_timezone'));
        $consentLocale = $this->payment->consent_locale;

        return new Content(
            markdown: 'mail.credit-payment-confirmation',
            with: [
                'packageTitles' => [
                    'en' => (string) ($snapshot['title_en'] ?? ''),
                    'bg' => (string) (($snapshot['title_bg'] ?? '') ?: ($snapshot['title_en'] ?? '')),
                ],
                'credits' => number_format($this->payment->credits),
                'price' => number_format($this->payment->amount_minor / 100, 2).' '.$this->payment->currency,
                'creditedAt' => $creditedAt?->format('Y-m-d H:i T') ?? '',
                'paymentId' => $this->payment->public_id,
                'consentSentence' => $this->payment->consented_at !== null && is_string($consentLocale)
                    ? CreditPurchaseConsent::sentence($consentLocale)
                    : null,
                'termsOfSaleUrl' => $this->termsOfSaleUrl,
                'mailBranding' => $this->mailBranding,
            ],
        );
    }

    /**
     * Confirms the receipt never contains attachments.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
