<?php

declare(strict_types=1);

namespace App\Utils;

final class HtmlHelper
{
    private const DANGEROUS_TAGS = 'script|iframe|object|embed|style|form|base|link|meta|svg|math|template';

    public static function html2Text(string $html): string
    {
        $text = preg_replace('#<br\s*/?>#i', "\n", $html);

        return strip_tags((string) $text);
    }

    public static function text2Html(string $text): string
    {
        return preg_replace("/\r\n|\r|\n/", '<br>', $text);
    }

    public static function removeScriptsFromHtml(string $html): string
    {
        $tags = self::DANGEROUS_TAGS;

        // Remove dangerous elements together with their content.
        $html = preg_replace('#<\s*('.$tags.')\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', (string) $html);
        // Remove any remaining opening/closing/self-closing dangerous tags.
        $html = preg_replace('#<\s*/?\s*('.$tags.')\b[^>]*>#is', '', (string) $html);

        // Remove inline event handlers (double-quoted, single-quoted, unquoted).
        $html = preg_replace('#\son\w+\s*=\s*"[^"]*"#i', '', (string) $html);
        $html = preg_replace("#\son\w+\s*=\s*'[^']*'#i", '', (string) $html);
        $html = preg_replace('#\son\w+\s*=\s*[^\s>]+#i', '', (string) $html);

        // Neutralize dangerous URI schemes inside attributes.
        $html = preg_replace(
            '#\b(href|src|xlink:href|formaction|action|poster|background)\s*=\s*(["\x27]?)\s*(?:javascript|vbscript|data)\s*:[^"\x27>\s]*\2#i',
            '\1=\2\2',
            (string) $html
        );

        return (string) $html;
    }
}
