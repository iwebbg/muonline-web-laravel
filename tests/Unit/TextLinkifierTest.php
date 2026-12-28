<?php

namespace Tests\Unit;

use App\Content\TextLinkifier;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Verifies that only http and https addresses in escaped text become safe links.
 */
final class TextLinkifierTest extends TestCase
{
    /**
     * Uses the production website address, so its own domains open in the same tab.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.url', 'https://mu97d.eu');
    }

    /**
     * Confirms each body text becomes the expected HTML after e() and linkify.
     */
    #[DataProvider('linkCases')]
    public function test_escaped_text_is_linkified(string $body, string $expectedHtml): void
    {
        $this->assertSame($expectedHtml, TextLinkifier::linkify(e($body)));
    }

    /**
     * Lists the supported and refused link shapes.
     *
     * @return array<string, array{string, string}>
     */
    public static function linkCases(): array
    {
        return [
            'plain external url' => [
                'Download: https://example.com/client',
                'Download: <a href="https://example.com/client" rel="noopener noreferrer nofollow" target="_blank">https://example.com/client</a>',
            ],
            'url before a period' => [
                'See https://example.com/rules.',
                'See <a href="https://example.com/rules" rel="noopener noreferrer nofollow" target="_blank">https://example.com/rules</a>.',
            ],
            'url in parentheses' => [
                '(mirror: https://example.com/files)',
                '(mirror: <a href="https://example.com/files" rel="noopener noreferrer nofollow" target="_blank">https://example.com/files</a>)',
            ],
            'balanced parentheses stay in the url' => [
                'Read https://en.wikipedia.org/wiki/MU_(game), please',
                'Read <a href="https://en.wikipedia.org/wiki/MU_(game)" rel="noopener noreferrer nofollow" target="_blank">https://en.wikipedia.org/wiki/MU_(game)</a>, please',
            ],
            'escaped ampersand in the query' => [
                'Vote at https://example.com/vote?site=1&id=2!',
                'Vote at <a href="https://example.com/vote?site=1&amp;id=2" rel="noopener noreferrer nofollow" target="_blank">https://example.com/vote?site=1&amp;id=2</a>!',
            ],
            'script stays escaped' => [
                '<script>alert(1)</script> https://example.com/<script>',
                '&lt;script&gt;alert(1)&lt;/script&gt; <a href="https://example.com/" rel="noopener noreferrer nofollow" target="_blank">https://example.com/</a>&lt;script&gt;',
            ],
            'quote ends the url' => [
                'Open "https://example.com/a" now',
                'Open &quot;<a href="https://example.com/a" rel="noopener noreferrer nofollow" target="_blank">https://example.com/a</a>&quot; now',
            ],
            'javascript scheme is not linked' => [
                'javascript:alert(document.cookie)',
                'javascript:alert(document.cookie)',
            ],
            'data scheme is not linked' => [
                'data:text/html;base64,PHNjcmlwdD4=',
                'data:text/html;base64,PHNjcmlwdD4=',
            ],
            'www without a scheme is not linked' => [
                'Visit www.example.com today',
                'Visit www.example.com today',
            ],
            'scheme without a host is not linked' => [
                'Type https:// and the address',
                'Type https:// and the address',
            ],
            'two urls on one line' => [
                'Site https://mu97d.eu and forum https://forum.example.com/t/1, thanks',
                'Site <a href="https://mu97d.eu" rel="noopener noreferrer nofollow">https://mu97d.eu</a> and forum <a href="https://forum.example.com/t/1" rel="noopener noreferrer nofollow" target="_blank">https://forum.example.com/t/1</a>, thanks',
            ],
            'own subdomain opens in the same tab' => [
                'Play at http://play.mu97d.eu/',
                'Play at <a href="http://play.mu97d.eu/" rel="noopener noreferrer nofollow">http://play.mu97d.eu/</a>',
            ],
            'look-alike domain is external' => [
                'https://mu97d.eu.example.com/',
                '<a href="https://mu97d.eu.example.com/" rel="noopener noreferrer nofollow" target="_blank">https://mu97d.eu.example.com/</a>',
            ],
        ];
    }

    /**
     * Confirms a long address is shortened on screen while the href keeps it whole.
     */
    public function test_long_url_text_is_shortened_but_href_is_full(): void
    {
        $url = 'https://example.com/downloads/'.str_repeat('client-', 10).'full.zip?part=1&mirror=2';

        $html = TextLinkifier::linkify(e($url));

        $this->assertStringContainsString('href="'.e($url).'"', $html);
        $this->assertMatchesRegularExpression('/>([^<]+)<\/a>$/u', $html);
        preg_match('/>([^<]+)<\/a>$/u', $html, $visibleMatch);
        $this->assertSame(60, mb_strlen(html_entity_decode($visibleMatch[1])));
        $this->assertStringEndsWith('…', $visibleMatch[1]);
    }
}
