<?php

namespace App\Content;

/**
 * Turns the http:// and https:// addresses in already escaped text into links.
 *
 * The input must already be passed through e(). The text is never unescaped:
 * the matched address is copied into the href as it is, so an escaped &amp;
 * stays &amp; and no quote or angle bracket can appear inside the attribute.
 */
final class TextLinkifier
{
    private const MAXIMUM_VISIBLE_LENGTH = 60;

    private const TRAILING_PUNCTUATION = '.,;:!?';

    /**
     * Matches an address that starts with http:// or https:// and is not part of a longer word.
     *
     * The address ends at whitespace or at an escaped <, >, " or ' character.
     */
    private const URL_PATTERN = '~(?<![\w/])https?://(?:(?!&(?:lt|gt|quot|#0?39|apos);)[^\s<>"\'])+~i';

    /**
     * Returns the escaped text with every http and https address wrapped in a link.
     */
    public static function linkify(string $escapedText): string
    {
        $linkedText = preg_replace_callback(
            self::URL_PATTERN,
            static fn (array $match): string => self::linkFor($match[0]),
            $escapedText,
        );

        return is_string($linkedText) ? $linkedText : $escapedText;
    }

    /**
     * Builds the link for one matched address and keeps trailing punctuation outside it.
     */
    private static function linkFor(string $matchedText): string
    {
        $url = $matchedText;
        $trailingText = '';
        $trimmedUrl = self::withoutTrailingPunctuation($url);

        while ($trimmedUrl !== $url) {
            $trailingText = substr($url, strlen($trimmedUrl)).$trailingText;
            $url = $trimmedUrl;
            $trimmedUrl = self::withoutTrailingPunctuation($url);
        }

        if (preg_match('~^https?://[^/?#]~i', $url) !== 1) {
            return $matchedText;
        }

        $targetAttributes = self::isInternal($url)
            ? ''
            : ' target="_blank"';

        return '<a href="'.$url.'" rel="noopener noreferrer nofollow"'.$targetAttributes.'>'
            .self::visibleText($url)
            .'</a>'
            .$trailingText;
    }

    /**
     * Removes one trailing punctuation mark or unbalanced closing bracket.
     */
    private static function withoutTrailingPunctuation(string $url): string
    {
        $lastCharacter = substr($url, -1);

        if (str_contains(self::TRAILING_PUNCTUATION, $lastCharacter)) {
            return substr($url, 0, -1);
        }

        if ($lastCharacter === ')' && substr_count($url, '(') < substr_count($url, ')')) {
            return substr($url, 0, -1);
        }

        if ($lastCharacter === ']' && substr_count($url, '[') < substr_count($url, ']')) {
            return substr($url, 0, -1);
        }

        return $url;
    }

    /**
     * Shortens a long address for display while the href keeps the full address.
     *
     * The shortening works on the decoded text and escapes it again, so an
     * escaped character is never cut in half.
     */
    private static function visibleText(string $escapedUrl): string
    {
        $decodedUrl = html_entity_decode($escapedUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if (mb_strlen($decodedUrl) <= self::MAXIMUM_VISIBLE_LENGTH) {
            return $escapedUrl;
        }

        return e(mb_substr($decodedUrl, 0, self::MAXIMUM_VISIBLE_LENGTH - 1)).'…';
    }

    /**
     * Reports whether an address points to this website or one of its subdomains.
     *
     * The website's own host comes from APP_URL, without a leading "www.".
     * With APP_URL set to https://mu97d.eu, both mu97d.eu and play.mu97d.eu count.
     */
    private static function isInternal(string $escapedUrl): bool
    {
        $decodedUrl = html_entity_decode($escapedUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $linkHost = parse_url($decodedUrl, PHP_URL_HOST);
        $websiteHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! is_string($linkHost) || ! is_string($websiteHost) || $websiteHost === '') {
            return false;
        }

        $linkHost = strtolower($linkHost);
        $websiteHost = preg_replace('/^www\./', '', strtolower($websiteHost)) ?? $websiteHost;

        return $linkHost === $websiteHost || str_ends_with($linkHost, '.'.$websiteHost);
    }
}
