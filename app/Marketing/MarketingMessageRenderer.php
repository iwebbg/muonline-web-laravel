<?php

namespace App\Marketing;

use Illuminate\Support\Str;

/**
 * Turns the Markdown an administrator writes into safe email HTML.
 */
final class MarketingMessageRenderer
{
    /**
     * Renders Markdown without raw HTML and without script or data links.
     */
    public function toHtml(string $markdown): string
    {
        return Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
