<?php

namespace App\Payments\Data;

use Carbon\CarbonImmutable;

/**
 * Records the buyer's consent to immediate delivery, given on the purchase form.
 */
final readonly class CreditPurchaseConsent
{
    /**
     * Creates one consent record for a credit purchase.
     */
    public function __construct(
        public string $text,
        public string $locale,
        public ?string $ipAddress,
        public int $termsPageId,
        public CarbonImmutable $consentedAt,
    ) {}

    /**
     * Builds the consent for the sentence shown in the given locale.
     */
    public static function given(string $locale, ?string $ipAddress, int $termsPageId): self
    {
        return new self(
            text: self::sentence($locale),
            locale: $locale,
            ipAddress: $ipAddress,
            termsPageId: $termsPageId,
            consentedAt: CarbonImmutable::now(),
        );
    }

    /**
     * Returns the plain consent sentence exactly as the buyer reads it in one locale.
     */
    public static function sentence(string $locale): string
    {
        return __('ui.account.credits_immediate_delivery_consent', [
            'terms' => __('ui.account.credits_terms_of_sale', [], $locale),
        ], $locale);
    }

    /**
     * Returns the credit_payments columns that store this consent.
     *
     * The sentence is stored as a SHA-256 hash with its locale, so the exact
     * wording can be proven later without copying it into every payment.
     *
     * @return array{consented_at: CarbonImmutable, consent_text_hash: string, consent_locale: string, consent_ip: string|null, consent_terms_page_id: int}
     */
    public function toPaymentAttributes(): array
    {
        return [
            'consented_at' => $this->consentedAt,
            'consent_text_hash' => hash('sha256', $this->text),
            'consent_locale' => $this->locale,
            'consent_ip' => $this->ipAddress,
            'consent_terms_page_id' => $this->termsPageId,
        ];
    }
}
