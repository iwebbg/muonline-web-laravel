<?php

namespace Tests\Unit;

use App\Website\VisitorAnalytics;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verifies when visitor analytics may run and which pages it may measure.
 */
final class VisitorAnalyticsTest extends TestCase
{
    /**
     * Confirms both values are required and the script must use HTTPS.
     */
    #[DataProvider('configurations')]
    public function test_it_requires_a_secure_script_and_a_website_key(
        string $scriptUrl,
        string $websiteKey,
        bool $expected,
    ): void {
        $analytics = new VisitorAnalytics($scriptUrl, $websiteKey);

        $this->assertSame($expected, $analytics->isConfigured());
    }

    /**
     * Provides complete, partial and unsafe configurations.
     *
     * @return array<string, array{string, string, bool}>
     */
    public static function configurations(): array
    {
        return [
            'complete' => ['https://stats.example.com/script.js', 'example.com', true],
            'nothing' => ['', '', false],
            'no key' => ['https://stats.example.com/script.js', '', false],
            'no script' => ['', 'example.com', false],
            'plain http' => ['http://stats.example.com/script.js', 'example.com', false],
            'not an address' => ['script.js', 'example.com', false],
        ];
    }

    /**
     * Confirms pages with a private token in their address are never measured.
     */
    public function test_it_skips_pages_with_a_private_address(): void
    {
        $analytics = new VisitorAnalytics('https://stats.example.com/script.js', 'example.com');

        $this->assertFalse($analytics->measuresRoute('password.reset'));
        $this->assertFalse($analytics->measuresRoute('account.activation'));
        $this->assertFalse($analytics->measuresRoute('marketing.unsubscribe'));
        $this->assertFalse($analytics->measuresRoute('account.credit-payments.return'));
        $this->assertTrue($analytics->measuresRoute('home'));
    }
}
