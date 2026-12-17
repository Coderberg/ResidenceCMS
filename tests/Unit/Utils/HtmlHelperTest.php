<?php

declare(strict_types=1);

namespace App\Tests\Unit\Utils;

use App\Utils\HtmlHelper;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class HtmlHelperTest extends TestCase
{
    private HtmlHelper $htmlHelper;

    protected function setUp(): void
    {
        $config = (new HtmlSanitizerConfig())
            ->allowSafeElements()
            ->allowRelativeLinks()
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer');

        $this->htmlHelper = new HtmlHelper(new HtmlSanitizer($config));
    }

    /**
     * @dataProvider getHtml
     */
    public function testTtml2Text(string $htmlString): void
    {
        $this->assertSame(
            'Lorem ipsum dolor sit amet',
            HtmlHelper::html2Text($htmlString)
        );
    }

    /**
     * @dataProvider getText
     */
    public function testText2Html(string $text, string $html): void
    {
        $this->assertSame($html, HtmlHelper::text2Html($text));
    }

    /**
     * @dataProvider getXssPayloads
     */
    public function testSanitizeHtmlRemovesXss(string $payload): void
    {
        $sanitized = $this->htmlHelper->sanitizeHtml($payload);

        $this->assertStringNotContainsStringIgnoringCase('onerror', $sanitized);
        $this->assertStringNotContainsStringIgnoringCase('onload', $sanitized);
        $this->assertStringNotContainsStringIgnoringCase('<script', $sanitized);
        $this->assertDoesNotMatchRegularExpression('/(?:javascript|vbscript|data)\s*:/i', $sanitized);
        $this->assertDoesNotMatchRegularExpression('/\son\w+\s*=/i', $sanitized);
    }

    public function testSanitizeHtmlKeepsSafeMarkup(): void
    {
        $html = '<p>Hello <strong>world</strong></p><a href="https://example.com">link</a>';
        $sanitized = $this->htmlHelper->sanitizeHtml($html);

        $this->assertStringContainsString('<p>', $sanitized);
        $this->assertStringContainsString('<strong>', $sanitized);
        $this->assertStringContainsString('https://example.com', $sanitized);
        $this->assertStringContainsString('noopener noreferrer', $sanitized);
    }

    public function testSanitizeHtmlNeutralizesEntityEncodedJavascriptUrls(): void
    {
        $payloads = [
            '<a href="javascript&#58;alert(1)">x</a>',
            '<a href="javas&#99;ript:alert(1)">x</a>',
            '<a href="&#106;&#97;&#118;&#97;&#115;&#99;&#114;&#105;&#112;&#116;&#58;alert(1)">x</a>',
        ];

        foreach ($payloads as $payload) {
            $sanitized = $this->htmlHelper->sanitizeHtml($payload);
            $this->assertDoesNotMatchRegularExpression(
                '/(?:javascript|vbscript|data)\s*:/i',
                html_entity_decode($sanitized, \ENT_QUOTES | \ENT_HTML5)
            );
            $this->assertStringNotContainsString('javascript:', html_entity_decode($sanitized, \ENT_QUOTES | \ENT_HTML5));
        }
    }

    private function getHtml(): \Generator
    {
        yield ['<div><h1>Lorem</h1> <p>ipsum <strong>dolor</strong> sit amet</p></div>'];
        yield ['Lorem <a href="https://localhost">ipsum</a> dolor sit amet'];
        yield ['Lorem <script>ipsum</script> dolor sit amet'];
        yield ['Lorem ipsum dolor sit amet'];
        yield ['Lorem ipsum <span class="text-danger">dolor</span> sit amet'];
    }

    private function getText(): \Generator
    {
        yield ["Lorem ipsum\r dolor sit amet", 'Lorem ipsum<br> dolor sit amet'];
        yield ["Lorem\n ipsum dolor\r sit amet", 'Lorem<br> ipsum dolor<br> sit amet'];
        yield ["Lorem\r\n ipsum dolor sit amet", 'Lorem<br> ipsum dolor sit amet'];
    }

    private function getXssPayloads(): \Generator
    {
        yield 'unquoted onerror' => ['<img src=x onerror=alert(document.cookie)>'];
        yield 'svg onload' => ['<svg onload=alert(1)>'];
        yield 'script tag' => ['<script>alert(1)</script>'];
        yield 'quoted onerror' => ['<img src=x onerror="alert(1)">'];
        yield 'javascript href' => ['<a href="javascript:alert(1)">x</a>'];
        yield 'details ontoggle' => ['<details open ontoggle=alert(1)>'];
        yield 'iframe' => ['<iframe src="javascript:alert(1)"></iframe>'];
    }
}
