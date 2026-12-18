<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * Delivers one marketing campaign message with a one-click unsubscribe link.
 */
final class MarketingCampaignMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Creates the message from already rendered, safe campaign HTML.
     */
    public function __construct(
        private readonly string $campaignSubject,
        private readonly ?string $preheader,
        private readonly string $bodyHtml,
        private readonly ?string $unsubscribeUrl,
        private readonly MailBranding $mailBranding,
    ) {}

    /**
     * Uses the website identity as the sender name and the campaign subject.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                address: (string) config('mail.from.address'),
                name: $this->mailBranding->senderName,
            ),
            subject: $this->campaignSubject,
        );
    }

    /**
     * Wraps the campaign body in the shared branded email layout.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.marketing-campaign',
            with: [
                'preheader' => $this->preheader,
                'bodyHtml' => $this->bodyHtml,
                'unsubscribeUrl' => $this->unsubscribeUrl,
                'mailBranding' => $this->mailBranding,
            ],
        );
    }

    /**
     * Lets mail programs offer their own unsubscribe button (RFC 8058).
     */
    public function headers(): Headers
    {
        if ($this->unsubscribeUrl === null) {
            return new Headers;
        }

        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->unsubscribeUrl.'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }
}
