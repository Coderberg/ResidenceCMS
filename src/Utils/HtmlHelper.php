<?php

declare(strict_types=1);

namespace App\Utils;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

final readonly class HtmlHelper
{
    public function __construct(
        private HtmlSanitizerInterface $htmlSanitizer,
    ) {
    }

    public static function html2Text(string $html): string
    {
        $text = preg_replace('#<br\s*/?>#i', "\n", $html);

        return strip_tags((string) $text);
    }

    public static function text2Html(string $text): string
    {
        return preg_replace("/\r\n|\r|\n/", '<br>', $text);
    }

    public function sanitizeHtml(string $html): string
    {
        return $this->htmlSanitizer->sanitize($html);
    }
}
